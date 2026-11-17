<?php

namespace App\Http\Controllers;

use Box\Spout\Writer\Common\Creator\WriterEntityFactory;
use Box\Spout\Common\Entity\Row;
use Box\Spout\Writer\Common\Creator\Style\StyleBuilder;
use Box\Spout\Common\Entity\Style\CellAlignment;
use Box\Spout\Common\Entity\Style\Color;

use Box\Spout\Common\Entity\Style\Border;
use Box\Spout\Writer\Common\Creator\Style\BorderBuilder;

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
use App\Modelos\TESCajaBanco;

use App\Traits\GeneralesTraits;
use App\Traits\AsientoModeloTraits;
use App\Traits\PlanContableTraits;
use App\Traits\ArchivoTraits;
use App\Traits\ReporteTraits;

use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use SSRS\Object\ExecutionParameters;
use SSRS\Report;
use View;
use Session;
use Hashids;
use Nexmo;
use Keygen;
use Yajra\Datatables\Datatables;
use ZipArchive;
use Maatwebsite\Excel\Facades\Excel;
use PDO;
use DateTime;
use PHPExcel_Cell;


class ReporteController extends Controller
{

    use GeneralesTraits;
    use AsientoModeloTraits;
    use PlanContableTraits;
    use ArchivoTraits;
    use ReporteTraits;

    public function actionGestionResultadoNaturaleza($idopcion)
    {

        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Ver');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/
        View::share('titulo', 'Estado de resultado por Naturaleza');
        $sel_periodo = '';

        $anio = $this->anio;
        $array_anio_pc = $this->pc_array_anio_cuentas_contable(Session::get('empresas_meta')->COD_EMPR);
        $combo_anio_pc = $this->gn_generacion_combo_array('Seleccione año', '', $array_anio_pc);

        $combo_periodo = $this->gn_combo_periodo_xanio_xempresa($anio, Session::get('empresas_meta')->COD_EMPR, '', 'Seleccione periodo');
        $funcion = $this;
        $lista_situacion_fin = array();

        return View::make('reporte/resultadonaturaleza',
            [
                'combo_anio_pc' => $combo_anio_pc,
                'combo_periodo' => $combo_periodo,
                'anio' => $anio,
                'sel_periodo' => $sel_periodo,
                'idopcion' => $idopcion,
                'funcion' => $funcion,
                'lista_situacion_fin' => $lista_situacion_fin,
            ]);

    }

    public function actionListarReporteCompraArrozBlanco($idopcion)
    {

        $fecha_inicio = date('Y-m-d');
        $fecha_fin = date('Y-m-d');

        View::share('titulo', 'Reporte Compras Arroz Blanco');

        return View::make('reporte/comprasarrozblanco',
            [
                'fecha_inicio' => $fecha_inicio,
                'fecha_fin' => $fecha_fin,
                'listacomprasarroz' => [],
                'idopcion' => $idopcion,
                'funcion' => $this,
                'ajax' => true
            ]);
    }

    public function actionAjaxListarReporteCompraArrozBlanco(Request $request)
    {
        $fecha_inicio = $request['fecha_inicio'];
        $fecha_fin = $request['fecha_fin'];
        $idopcion = $request['idopcion'];
        $listacomprasarroz = $this->obtener_tabla_compras_arroz_blanco($fecha_inicio, $fecha_fin, Session::get('empresas_meta')->COD_EMPR, "DIV_SIN_CON_CPE_PA");
        $funcion = $this;

        return View::make('reporte/ajax/alistacomprasarrozblanco',
            [
                'listacomprasarroz' => $listacomprasarroz,
                'idopcion' => $idopcion,
                'funcion' => $funcion,
                'ajax' => true
            ]);
    }

    public function actionListarReporteCajaContabilidad($idopcion)
    {
        $fecha_inicio = date('Y-m-d');
        $fecha_fin = date('Y-m-d');
        $combo_caja = $this->gn_array_caja(Session::get('empresas_meta')->COD_EMPR);
        $combo_centro = $this->gn_array_centro();

        View::share('titulo', 'Reporte Caja Contabilidad');

        return View::make('reporte/reportecajacontabilidad',
            [
                'fecha_inicio' => $fecha_inicio,
                'fecha_fin' => $fecha_fin,
                'listareportecajacontabilidad' => [],
                'combo_caja' => $combo_caja,
                'combo_centro' => $combo_centro,
                'idopcion' => $idopcion,
                'funcion' => $this,
                'ajax' => true
            ]);
    }

    public function actionListarReporteCajaBancos($idopcion)
    {
        $fecha_inicio = date('Y-m-d');
        $fecha_fin = date('Y-m-d');

        View::share('titulo', 'Reporte de Movimiento de Caja / Bancos');

        $anio = $this->anio;

        $combo_caja = $this->gn_array_caja(Session::get('empresas_meta')->COD_EMPR);
        $combo_centro = $this->gn_array_centro();

        $array_anio_pc = $this->pc_array_anio_cuentas_contable(Session::get('empresas_meta')->COD_EMPR);
        $combo_anio_pc = $this->gn_generacion_combo_array('Seleccione año', '', $array_anio_pc);

        $combo_moneda = $this->gn_generacion_combo_categoria('MONEDA', 'Seleccione moneda', '');
        $combo_tipo_documento = $this->gn_generacion_combo_tipo_documento_sunat('STD.TIPO_DOCUMENTO', 'COD_TIPO_DOCUMENTO', 'TXT_TIPO_DOCUMENTO', 'Seleccione tipo documento', '');

        $anio_defecto = date('Y');
        $mes_defecto = date('m');

        $array_periodo_pc = $this->gn_periodo_actual_xanio_xempresa($anio_defecto, $mes_defecto, Session::get('empresas_meta')->COD_EMPR);
        $combo_periodo = $this->gn_combo_periodo_xanio_xempresa($anio_defecto, Session::get('empresas_meta')->COD_EMPR, '', 'Seleccione periodo');
        if (is_null($array_periodo_pc)) {
            $array_periodo_pc = \App\Modelos\CONPeriodo::where('COD_ESTADO', '=', 1)
                ->where('COD_ANIO', '=', $anio_defecto)
                ->where('COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
                ->orderBy('COD_MES', 'desc')
                ->first();
        }
        $periodo_defecto = !is_null($array_periodo_pc) ? $array_periodo_pc->COD_PERIODO : '';

        $sel_tipo_descuento = '';
        $combo_descuento = $this->co_generacion_combo_detraccion('DESCUENTO', 'Seleccione tipo descuento', '');

        $array_nivel_pc = $this->pc_array_nivel_cuentas_contable(Session::get('empresas_meta')->COD_EMPR, $anio);
        $combo_nivel_pc = $this->gn_generacion_combo_array('Seleccione nivel', '', $array_nivel_pc);

        $array_cuenta = $this->pc_array_nro_cuentas_nombre_xnivel(Session::get('empresas_meta')->COD_EMPR, '6', $anio);
        $combo_cuenta = $this->gn_generacion_combo_array('Seleccione cuenta contable', '', $array_cuenta);

        $combo_partida = $this->gn_generacion_combo_categoria('CONTABILIDAD_PARTIDA', 'Seleccione partida', '');

        $combo_tipo_igv = $this->gn_generacion_combo_categoria('CONTABILIDAD_IGV', 'Seleccione tipo igv', '');

        $combo_porc_tipo_igv = array('' => 'Seleccione porcentaje', '0' => '0%', '10' => '10%', '10.5' => '10.5%', '18' => '18%');

        $combo_activo = array('1' => 'ACTIVO', '0' => 'ELIMINAR');

        $combo_tipo_asiento = $this->gn_generacion_combo_categoria('TIPO_ASIENTO', 'Seleccione tipo asiento', '');

        $combo_tipo_ivap = $this->gn_generacion_combo_categoria('CONTABILIDAD_IVAP', 'Seleccione tipo ivap', '');
        $defecto_tipo_ivap = '';

        $combo_porc_tipo_ivap = array('' => 'Seleccione porcentaje', '0' => '0%', '4' => '4%');
        $defecto_porc_tipo_ivap = '';

        $funcion = $this;

        return View::make('reporte/reportecajabancos',
            [
                'fecha_inicio' => $fecha_inicio,
                'fecha_fin' => $fecha_fin,
                'listareportecajacontabilidad' => [],
                'combo_caja' => $combo_caja,
                'combo_centro' => $combo_centro,
                //NUEVO
                'array_anio' => $combo_anio_pc,
                'array_periodo' => $combo_periodo,
                'defecto_anio' => $anio_defecto,
                'defecto_periodo' => $periodo_defecto,
                'combo_tipo_documento' => $combo_tipo_documento,
                'combo_moneda_asiento' => $combo_moneda,
                'combo_descuento' => $combo_descuento,
                'combo_tipo_asiento' => $combo_tipo_asiento,
                'combo_nivel_pc' => $combo_nivel_pc,
                'combo_cuenta' => $combo_cuenta,
                'combo_partida' => $combo_partida,
                'combo_tipo_igv' => $combo_tipo_igv,
                'combo_porc_tipo_igv' => $combo_porc_tipo_igv,
                'combo_activo' => $combo_activo,
                'combo_tipo_ivap' => $combo_tipo_ivap,
                'combo_porc_tipo_ivap' => $combo_porc_tipo_ivap,
                // NUEVO
                'idopcion' => $idopcion,
                'funcion' => $this,
                'ajax' => true
            ]);
    }

    public function actionListarCajaCentro(Request $request)
    {
        $cod_centro = is_null($request['centro']) ? '' : $request['centro'];

        if ($cod_centro <> '') {
            $combo_caja = $this->gn_array_caja_centro(Session::get('empresas_meta')->COD_EMPR, $cod_centro);
        } else {
            $combo_caja = $this->gn_array_caja(Session::get('empresas_meta')->COD_EMPR);
        }

        return View::make('general/combo/ccajareporte',
            [
                'combo_caja' => $combo_caja,
                'funcion' => $this,
                'ajax' => true
            ]);
    }

    public function actionListarCajaBancosCentro(Request $request)
    {
        $cod_centro = is_null($request['centro']) ? '' : $request['centro'];
        $tipo_operacion = is_null($request['tipo']) ? '' : $request['tipo'];

        if ($cod_centro <> '') {
            if($tipo_operacion === 'opt_caja') {
                $combo_caja = $this->gn_array_caja_centro(Session::get('empresas_meta')->COD_EMPR, $cod_centro);
            } else {
                $combo_caja = $this->gn_array_bancos_centro(Session::get('empresas_meta')->COD_EMPR, $cod_centro);
            }
        } else {
            if($tipo_operacion === 'opt_caja') {
                $combo_caja = $this->gn_array_caja(Session::get('empresas_meta')->COD_EMPR);
            } else {
                $combo_caja = $this->gn_array_bancos(Session::get('empresas_meta')->COD_EMPR);
            }
        }

        return View::make('general/combo/ccajabancoreporte',
            [
                'combo_caja' => $combo_caja,
                'funcion' => $this,
                'ajax' => true
            ]);
    }

    public function actionListarReporteCajaContabilidadAjax(Request $request)
    {
        $tipo_operacion = 'MOV';
        $codempresa = Session::get('empresas_meta')->COD_EMPR;
        $fechaini = $request['startDate'];
        $fechafin = $request['endDate'];
        $cod_centro = $request['centro'];
        $tipo_movimiento = '';
        $cod_caja_banco = $request['caja'];
        $ind_caja = 1;
        $ind_banco = 0;
        $idopcion = $request['idopcion'];

        $listareportecajacontabilidad = $this->obtener_tabla_reporte_caja($tipo_operacion, $codempresa, $cod_centro,
            $fechaini, $fechafin, $tipo_movimiento, $ind_caja, $ind_banco, $cod_caja_banco);

        $funcion = $this;

        return View::make('reporte/ajax/alistareportecajacontabilidad',
            [
                'listareportecajacontabilidad' => $listareportecajacontabilidad,
                'idopcion' => $idopcion,
                'funcion' => $funcion,
                'ajax' => true
            ]);
    }

    public function actionListarReporteCajaBancosAjax(Request $request)
    {
        $tipo_operacion = 'CBC';
        $codempresa = Session::get('empresas_meta')->COD_EMPR;
        $fechaini = $request['startDate'];
        $fechafin = $request['endDate'];
        $idopcion = $request['idopcion'];
        $cod_centro = is_null($request['centro']) ? '' : $request['centro'];
        $tipo = $request['tipo'];
        $cod_caja = is_null($request['caja']) ? '' : $request['caja'];
        $banco = 0;
        $caja = 0;

        if($tipo === 'opt_caja') {
            $caja = 1;
        } else {
            $banco = 1;
        }

        $listareportecajacontabilidad = $this->obtener_tabla_reporte_caja($tipo_operacion, $codempresa, $cod_centro,
            $fechaini, $fechafin, '', $caja, $banco, $cod_caja);

        $funcion = $this;

        return View::make('reporte/ajax/alistareportecajabancos',
            [
                'listareportecajacontabilidad' => $listareportecajacontabilidad,
                'idopcion' => $idopcion,
                'funcion' => $funcion,
                'ajax' => true
            ]);
    }

    public function actionAjaxListarReporteCompraArrozBlancoExcel(Request $request)
    {
        set_time_limit(0);
        $fecha_inicio = $request['startDate'];
        $fecha_fin = $request['endDate'];
        $listacomprasarroz = $this->obtener_tabla_compras_arroz_blanco($fecha_inicio, $fecha_fin, Session::get('empresas_meta')->COD_EMPR, "DIV_SIN_CON_CPE_PA");

        $nombre = 'ReporteComprasArrozBlanco.xlsx';
        $path = storage_path('reportesdiv/' . $nombre);

        $this->llenarexcel($path, $listacomprasarroz);

        if (file_exists($path)) {
            return Response::download($path);
        }
    }

    // Convierte un DateTime a número de serie compatible con Excel
    private function dateToExcelSerialNumber(DateTime $date)
    {
        /*
        $unixTime = $date->getTimestamp();
        $excelStart = (new DateTime('1899-12-30'))->getTimestamp(); // Excel base
        return ($unixTime - $excelStart) / 86400;
        */

        $date->setTimezone(new \DateTimeZone('UTC'));
        $excelStart = new DateTime('1899-12-30', new \DateTimeZone('UTC'));

        return ($date->getTimestamp() - $excelStart->getTimestamp()) / 86400;

    }

    public function actionListarReporteCajaContabilidadExcel(Request $request)
    {
        set_time_limit(0);

        $tipo_operacion = 'MOV';
        $codempresa = Session::get('empresas_meta')->COD_EMPR;
        $fechaini = $request['startDate'];
        $fechafin = $request['endDate'];
        $cod_centro = is_null($request['centro']) ? '' : $request['centro'];
        $tipo_movimiento = '';
        $cod_caja_banco = is_null($request['caja']) ? '' : $request['caja'];;
        $ind_caja = 1;
        $ind_banco = 0;
        $funcion = $this;

        $listareportecajacontabilidad = $this->obtener_tabla_reporte_caja($tipo_operacion, $codempresa, $cod_centro,
            $fechaini, $fechafin, $tipo_movimiento, $ind_caja, $ind_banco, $cod_caja_banco);

        $titulo = 'REPORTE-CAJA-' . Session::get('empresas_meta')->NOM_EMPR;

        Excel::create($titulo, function ($excel) use ($listareportecajacontabilidad, $funcion) {
            $excel->sheet('Reporte Caja', function ($sheet) use ($listareportecajacontabilidad, $funcion) {
                $sheet->setStyle(array(
                    'font' => array(
                        'name' => 'Calibri',
                        'size' => 9
                    )
                ));
                $sheet->setColumnFormat(array(
                    'K:L' => '#,##0.00',
                    'A:B' => NumberFormat::FORMAT_DATE_YYYYMMDD
                ));
                $sheet->setAutoSize(true);
                $sheet->loadView('reporte/excel/alistareportecajacontabilidad')
                    ->with('funcion', $funcion)
                    ->with('listareportecajacontabilidad', $listareportecajacontabilidad);
            });
        })->export('xlsx');
    }

    public function actionListarReporteCajaBancosExcel(Request $request)
    {
        set_time_limit(0);

        $tipo_operacion = 'CBC';
        $codempresa = Session::get('empresas_meta')->COD_EMPR;
        $fechaini = $request['startDate'];
        $fechafin = $request['endDate'];

        $cod_centro = is_null($request['centro']) ? '' : $request['centro'];
        $tipo = $request['tipo'];
        $cod_caja = is_null($request['caja']) ? '' : $request['caja'];
        $banco = 0;
        $caja = 0;

        if ($tipo === 'opt_caja') {
            $caja = 1;
        } else {
            $banco = 1;
        }

        $listareportecajacontabilidad = $this->obtener_tabla_reporte_caja($tipo_operacion, $codempresa, $cod_centro,
            $fechaini, $fechafin, '', $caja, $banco, $cod_caja);

        $titulo = 'REPORTE-CAJA-BANCOS-' . Session::get('empresas_meta')->NOM_EMPR;

        if (!file_exists(storage_path('reportesdiv'))) {
            mkdir(storage_path('reportesdiv'), 0777, true);
        }

        $nombre = $titulo . '.xlsx';
        $path = storage_path('reportesdiv/' . $nombre);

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
            ->setFormat('#,##0.00')
            ->setFontSize(8)
            ->setFontColor(Color::BLACK)
            ->setShouldWrapText(false)
            ->setCellAlignment(CellAlignment::RIGHT)
            ->setBorder($border)
            ->build();

        $style_fecha = (new StyleBuilder())
            ->setFontName('Cambria')
            ->setFormat('yyyy-mm-dd')
            ->setFontSize(8)
            ->setFontColor(Color::BLACK)
            ->setShouldWrapText(false)
            ->setCellAlignment(CellAlignment::RIGHT)
            ->setBorder($border)
            ->build();

        $newSheet1 = $writer->getCurrentSheet();
        $newSheet1->setName('Reporte Caja');

        $headers = [
            WriterEntityFactory::createCell('EMPRESA'),
            WriterEntityFactory::createCell('CENTRO'),
            WriterEntityFactory::createCell('CATEGORIA OPERACION ORIGEN'),
            WriterEntityFactory::createCell('TIPO CUENTA'),
            WriterEntityFactory::createCell('CAJA / BANCO'),
            WriterEntityFactory::createCell('NRO. CUENTA CCI'),
            WriterEntityFactory::createCell('FECHA REGISTRO'),
            WriterEntityFactory::createCell('FECHA MOVIMIENTO'),
            WriterEntityFactory::createCell('COD. OPERACIÓN'),
            WriterEntityFactory::createCell('NRO. OPERACIÓN'),
            WriterEntityFactory::createCell('MONEDA'),
            WriterEntityFactory::createCell('TIPO OPERACIÓN CAJA'),
            WriterEntityFactory::createCell('CAN. INGRESO'),
            WriterEntityFactory::createCell('CAN. EGRESO'),
            WriterEntityFactory::createCell('CAN. SALDO'),
            WriterEntityFactory::createCell('FLUJO CAJA'),
            WriterEntityFactory::createCell('ITEM MOVIMIENTO'),
            WriterEntityFactory::createCell('CONCEPTO CONCILIACIÓN'),
            WriterEntityFactory::createCell('DESCRIPCIÓN'),
            WriterEntityFactory::createCell('GLOSA'),
            WriterEntityFactory::createCell('EMPRESA AFECTA'),
            WriterEntityFactory::createCell('COD. DOCUMENTO'),
            WriterEntityFactory::createCell('COD. TIPO DOCUMENTO'),
            WriterEntityFactory::createCell('DOCUMENTOS'),
            WriterEntityFactory::createCell('USUARIO CREACIÓN'),
            WriterEntityFactory::createCell('COD. ASIENTO'),
        ];

        $headerRow = WriterEntityFactory::createRow($headers, $style_cabecera);
        $writer->addRow($headerRow);

        $ingreso = 0.00;
        $egreso = 0.00;
        $saldo = 0.00;

        foreach ($listareportecajacontabilidad as $item) {
            // Parse dates safely
            if (!empty($item["FEC_REGISTO_CAJABANCO"])) {
                try {
                    $excelDateReg = $this->dateToExcelSerialNumber(new DateTime($item["FEC_REGISTO_CAJABANCO"]));
                    $cellReg = WriterEntityFactory::createCell($excelDateReg, $style_fecha);
                } catch (\Exception $e) {
                    $cellReg = WriterEntityFactory::createCell($item["FEC_REGISTO_CAJABANCO"], $style_general);
                }
            } else {
                $cellReg = WriterEntityFactory::createCell('', $style_general);
            }

            if (!empty($item["FEC_MOVIMIENTO_CAJABANCO"])) {
                try {
                    $excelDateMov = $this->dateToExcelSerialNumber(new DateTime($item["FEC_MOVIMIENTO_CAJABANCO"]));
                    $cellMov = WriterEntityFactory::createCell($excelDateMov, $style_fecha);
                } catch (\Exception $e) {
                    $cellMov = WriterEntityFactory::createCell($item["FEC_MOVIMIENTO_CAJABANCO"], $style_general);
                }
            } else {
                $cellMov = WriterEntityFactory::createCell('', $style_general);
            }

            $ingresoVal = (double)($item["CAN_INGRESO"] ?? 0);
            $egresoVal = (double)($item["CAN_EGRESO"] ?? 0);
            $saldoVal = (double)($item["CAN_SALDO"] ?? 0);

            $ingreso += $ingresoVal;
            $egreso += $egresoVal;
            $saldo += $saldoVal;

            $cells = [
                WriterEntityFactory::createCell($item["EMPRESA_SISTEMA"] ?? '', $style_general),
                WriterEntityFactory::createCell($item["NOM_CENTRO"] ?? '', $style_general),
                WriterEntityFactory::createCell($item["NOM_CAT_OP_ORIGEN"] ?? '', $style_general),
                WriterEntityFactory::createCell($item["TIPO_CUENTA"] ?? '', $style_general),
                WriterEntityFactory::createCell($item["NOM_BANCO_CAJA"] ?? '', $style_general),
                WriterEntityFactory::createCell($item["TXT_NRO_CCI"] ?? '', $style_general),
                $cellReg,
                $cellMov,
                WriterEntityFactory::createCell($item["COD_OPERACION"] ?? '', $style_general),
                WriterEntityFactory::createCell($item["NRO_OPERACION"] ?? '', $style_general),
                WriterEntityFactory::createCell($item["MONEDA"] ?? '', $style_general),
                WriterEntityFactory::createCell($item["TIPO"] ?? '', $style_general),
                WriterEntityFactory::createCell($ingresoVal, $style_number),
                WriterEntityFactory::createCell($egresoVal, $style_number),
                WriterEntityFactory::createCell($saldoVal, $style_number),
                WriterEntityFactory::createCell($item["FLUJO_CAJA"] ?? '', $style_general),
                WriterEntityFactory::createCell($item["ITEM_MOVIMIENTO"] ?? '', $style_general),
                WriterEntityFactory::createCell($item["CONCEPTO_CONCILIACION"] ?? '', $style_general),
                WriterEntityFactory::createCell($item["DESCRIPCION"] ?? '', $style_general),
                WriterEntityFactory::createCell($item["TXT_GLOSA"] ?? '', $style_general),
                WriterEntityFactory::createCell($item["EMPR_AFECTA"] ?? '', $style_general),
                WriterEntityFactory::createCell($item["COD_DOCUMENTO"] ?? '', $style_general),
                WriterEntityFactory::createCell($item["COD_TIPO_DOCUMENTO"] ?? '', $style_general),
                WriterEntityFactory::createCell($item["DOCUMENTO"] ?? '', $style_general),
                WriterEntityFactory::createCell($item["USUARIOCREACION"] ?? '', $style_general),
                WriterEntityFactory::createCell($item["COD_ASIENTO_DOC"] ?? '', $style_general),
            ];

            $row = WriterEntityFactory::createRow($cells);
            $writer->addRow($row);
        }

        // Add formatted footer totals row
        $style_total = (new StyleBuilder())
            ->setFontName('Cambria')
            ->setFontBold()
            ->setFontSize(9)
            ->setFontColor(Color::BLACK)
            ->setShouldWrapText(false)
            ->setCellAlignment(CellAlignment::LEFT)
            ->setBorder($border)
            ->setBackgroundColor(Color::rgb(224, 224, 224))
            ->build();

        $style_total_number = (new StyleBuilder())
            ->setFontName('Cambria')
            ->setFontBold()
            ->setFormat('#,##0.00')
            ->setFontSize(9)
            ->setFontColor(Color::BLACK)
            ->setShouldWrapText(false)
            ->setCellAlignment(CellAlignment::RIGHT)
            ->setBorder($border)
            ->setBackgroundColor(Color::rgb(224, 224, 224))
            ->build();

        $cells_total = [
            WriterEntityFactory::createCell('TOTAL', $style_total),
        ];
        for ($i = 1; $i < 12; $i++) {
            $cells_total[] = WriterEntityFactory::createCell('', $style_total);
        }
        $cells_total[] = WriterEntityFactory::createCell($ingreso, $style_total_number);
        $cells_total[] = WriterEntityFactory::createCell($egreso, $style_total_number);
        $cells_total[] = WriterEntityFactory::createCell($saldo, $style_total_number);
        for ($i = 0; $i < 11; $i++) {
            $cells_total[] = WriterEntityFactory::createCell('', $style_total);
        }

        $row_total = WriterEntityFactory::createRow($cells_total);
        $writer->addRow($row_total);

        $writer->close();

        if (file_exists($path)) {
            return Response::download($path)->deleteFileAfterSend(true);
        }
    }

    public function actionAjaxPruebitaExcel(Request $request)
    {
        set_time_limit(0);

        $nombre = 'pruebitaexcel.xlsx';
        $path = storage_path('reportesdiv/' . $nombre);

        $this->prueba_excel_fecha($path);

        if (file_exists($path)) {
            return Response::download($path);
        }
    }

    public function prueba_excel_fecha($path)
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

        $style_fecha = (new StyleBuilder())
            ->setFontName('Cambria')
            ->setFormat('yyyy-mm-dd')
            ->setFontSize(9)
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
        $newSheet1->setName('Compras Arroz Blanco');

        $cells = [
            WriterEntityFactory::createCell('CLIENTE'),
            WriterEntityFactory::createCell('CENTRO')
        ];

        /** AGREGAR CABECERA EXCEL */
        $singleRow = WriterEntityFactory::createRow($cells, $style_cabecera);
        $writer->addRow($singleRow);

        $date = new DateTime('2025-06-06');
        $date01 = new DateTime('2025-07-06');

        // Convertir a número de serie Excel
        $excelDate = $this->dateToExcelSerialNumber($date);
        $excelDate01 = $this->dateToExcelSerialNumber($date01);

        for ($i = 0; $i < 1000; $i++) {
            if ($i > 50) {
                $cells = [
                    WriterEntityFactory::createCell(250000000.56, $style_number),
                    WriterEntityFactory::createCell($excelDate01, $style_fecha)
                ];
            } else {
                $cells = [
                    WriterEntityFactory::createCell(25000000.56, $style_number),
                    WriterEntityFactory::createCell($excelDate, $style_fecha)
                ];
            }
            $singleRow = WriterEntityFactory::createRow($cells);
            $writer->addRow($singleRow);
        }

        $writer->close();

    }

    public function llenarexcel($path, $listacomprasarroz)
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
            ->setFormat('0.00')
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
        $newSheet1->setName('Compras Arroz Blanco');

        $cells = [
            WriterEntityFactory::createCell('CLIENTE'),
            WriterEntityFactory::createCell('CENTRO'),
            WriterEntityFactory::createCell('ORDEN COMPRA'),
            WriterEntityFactory::createCell('TIPO DOCUMENTO'),
            WriterEntityFactory::createCell('NRO. SERIE'),
            WriterEntityFactory::createCell('NRO. DOCUMENTO'),
            WriterEntityFactory::createCell('ESTADO DOCUMENTO'),
            WriterEntityFactory::createCell('FECHA EMISIÓN'),
            WriterEntityFactory::createCell('PROVEEDOR'),
            WriterEntityFactory::createCell('TIPO PRODUCTO'),
            WriterEntityFactory::createCell('NOMBRE PRODUCTO'),
            WriterEntityFactory::createCell('CANTIDAD'),
            WriterEntityFactory::createCell('PRECIO'),
            WriterEntityFactory::createCell('SUBTOTAL'),
            WriterEntityFactory::createCell('GLOSA')
        ];

        /** AGREGAR CABECERA EXCEL */
        $singleRow = WriterEntityFactory::createRow($cells, $style_cabecera);
        $writer->addRow($singleRow);

        foreach ($listacomprasarroz as $item) {
            $cells = [
                WriterEntityFactory::createCell($item["CLIENTE"], $style_general),
                WriterEntityFactory::createCell($item["CENTRO"], $style_general),
                WriterEntityFactory::createCell($item["ORDEN_COMPRA"], $style_general),
                WriterEntityFactory::createCell($item["TIP_DOCUMENTO"], $style_general),
                WriterEntityFactory::createCell($item["NRO_SERIE"], $style_general),
                WriterEntityFactory::createCell($item["NRO_DOC"], $style_general),
                WriterEntityFactory::createCell($item["ESTADO_DOC"], $style_general),
                WriterEntityFactory::createCell($item["FEC_EMISION"], $style_fecha),
                WriterEntityFactory::createCell($item["PROVEEDOR"], $style_general),
                WriterEntityFactory::createCell($item["TIPO_PRODUCTO"], $style_general),
                WriterEntityFactory::createCell($item["NOMBRE_PRODUCTO"], $style_general),
                WriterEntityFactory::createCell($item["CAN_PRODUCTO"], $style_number),
                WriterEntityFactory::createCell($item["PRECIO"], $style_number),
                WriterEntityFactory::createCell($item["SUBTOTAL"], $style_number),
                WriterEntityFactory::createCell($item["GLOSA"], $style_general)
            ];
            $singleRow = WriterEntityFactory::createRow($cells);
            $writer->addRow($singleRow);
        }

        $writer->close();

    }

    public function actionAjaxBuscarResultadoNaturaleza(Request $request)
    {
/*
        $anio = $request['anio'];
        $periodo_inicio_id = $request['periodo_inicio_id'];
        $periodo_fin_id = $request['periodo_fin_id'];
        $idopcion = $request['idopcion'];

        $periodoinicio = CONPeriodo::where('COD_PERIODO', '=', $periodo_inicio_id)->first();
        $periodofin = CONPeriodo::where('COD_PERIODO', '=', $periodo_fin_id)->first();

        $periodo_array = CONPeriodo::where('COD_ANIO', '=', $anio)
            ->where('COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
            ->where('CON.PERIODO.COD_MES', '>=', $periodoinicio->COD_MES)
            ->where('CON.PERIODO.COD_MES', '<=', $periodofin->COD_MES)
            ->pluck('COD_PERIODO')->toArray();


        $suma = WEBAsiento::join('WEB.asientomovimientos', 'WEB.asientomovimientos.COD_ASIENTO', '=', 'WEB.asientos.COD_ASIENTO')
            ->join('CON.PERIODO', 'CON.PERIODO.COD_PERIODO', '=', 'WEB.asientos.COD_PERIODO')
            ->where('WEB.asientos.COD_CATEGORIA_ESTADO_ASIENTO', '=', 'IACHTE0000000025')
            ->where('WEB.asientos.COD_ESTADO', '=', '1')
            ->where('WEB.asientomovimientos.COD_ESTADO ', '=', '1')
            ->where('WEB.asientos.COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
            ->whereIn('CON.PERIODO.COD_PERIODO', $periodo_array);


        $array_cuenta = $suma->select('TXT_CUENTA_CONTABLE')->distinct()->pluck('TXT_CUENTA_CONTABLE')->toArray();

        $listacuentacontable = $this->pc_lista_cuentas_contable_naturaleza_detallado_array_cuenta(Session::get('empresas_meta')->COD_EMPR, $anio, $array_cuenta);


        $funcion = $this;

        return View::make('reporte/ajax/alistaresultadonaturaleza',
            [
                'listacuentacontable' => $listacuentacontable,
                'periodo_inicio_id' => $periodo_inicio_id,
                'periodo_fin_id' => $periodo_fin_id,
                'idopcion' => $idopcion,
                'suma' => $suma,
                'funcion' => $funcion,
                'array_cuenta' => $array_cuenta,
                'periodo_array' => $periodo_array,
                'anio' => $anio,
                'ajax' => true,
            ]);*/

        set_time_limit(0);

        $anio = $request['anio'];
        $periodo_inicio_id = $request['periodo_inicio_id'];
        $periodo_fin_id = $request['periodo_fin_id'];
        $idopcion = $request['idopcion'];

        $periodoinicio = CONPeriodo::where('COD_PERIODO', '=', $periodo_inicio_id)->first();
        $periodofin = CONPeriodo::where('COD_PERIODO', '=', $periodo_fin_id)->first();

        $periodo_array = CONPeriodo::where('COD_ANIO', '=', $anio)
            ->where('COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
            ->where('CON.PERIODO.COD_MES', '>=', $periodoinicio->COD_MES)
            ->where('CON.PERIODO.COD_MES', '<=', $periodofin->COD_MES)
            ->orderBy('COD_PERIODO', 'ASC')
            ->pluck('COD_PERIODO')->toArray();

        $listaperiodos = CONPeriodo::where('COD_ANIO', '=', $anio)
            ->where('COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
            ->where('CON.PERIODO.COD_MES', '>=', $periodoinicio->COD_MES)
            ->where('CON.PERIODO.COD_MES', '<=', $periodofin->COD_MES)
            ->orderBy('COD_PERIODO', 'ASC')
            ->get();

        $periodos = "";
        $contador = 0;

        foreach ($periodo_array as $periodo) {
            if ($contador == 0) {
                $periodos = $periodos . "'" . $periodo . "'";
            } else {
                $periodos = $periodos . ",'" . $periodo . "'";
            }
            $contador++;
        }

        $funcion = $this;

        $listacuentacontable = $this->generar_estado_resultado(Session::get('empresas_meta')->COD_EMPR, $periodos, 'N', '');

        //dd($listacuentacontable);

        return View::make('reporte/ajax/alistaresultadonaturaleza',
            [
                'listacuentacontable' => $listacuentacontable,
                'listaperiodo' => $listaperiodos,
                'periodo_inicio_id' => $periodo_inicio_id,
                'periodo_fin_id' => $periodo_fin_id,
                'idopcion' => $idopcion,
                'funcion' => $funcion,
                'ajax' => true
            ]);

    }


    public function actionIngresoMensualExcel(Request $request)
    {


        set_time_limit(0);

        $anio = $request['anio'];
        $periodo_inicio_id = $request['periodo_inicio_id'];
        $periodo_fin_id = $request['periodo_fin_id'];
        $moneda_id = $request['moneda_id'];
        $cuenta_inicio_id = $request['cuenta_inicio_id'];
        $cuenta_fin_id = $request['cuenta_fin_id'];

        $ingresosmensuales = $this->rp_ingresos_mensuales($anio, $periodo_inicio_id, $periodo_fin_id, $moneda_id, $cuenta_inicio_id, $cuenta_fin_id);
        //dd($ingresosmensuales);

        $periodoinicio = CONPeriodo::where('COD_PERIODO', '=', $periodo_inicio_id)->first();
        $periodofin = CONPeriodo::where('COD_PERIODO', '=', $periodo_fin_id)->first();

        $lista_periodo = CONPeriodo::where('COD_ANIO', '=', $anio)
            ->where('COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
            ->where('CON.PERIODO.COD_MES', '>=', $periodoinicio->COD_MES)
            ->where('CON.PERIODO.COD_MES', '<=', $periodofin->COD_MES)
            ->get();

        $funcion = $this;

        $titulo = 'INGRESOS-MENSUAL-' . Session::get('empresas_meta')->NOM_EMPR;

        Excel::create($titulo, function ($excel) use ($lista_periodo, $ingresosmensuales, $funcion) {
            $excel->sheet('situacionfinanciera', function ($sheet) use ($lista_periodo, $ingresosmensuales, $funcion) {
                $sheet->loadView('reporte/excel/listaingresomensual')->with('ingresosmensuales', $ingresosmensuales)
                    ->with('funcion', $funcion)
                    ->with('lista_periodo', $lista_periodo);
            });
        })->export('xls');


    }


    public function actionResutadoNaturalezaExcel(Request $request)
    {

/*
        set_time_limit(0);

        $anio = $request['anio'];
        $periodo_inicio_id = $request['periodo_inicio_id'];
        $periodo_fin_id = $request['periodo_fin_id'];
        $idopcion = $request['idopcion'];


        $periodoinicio = CONPeriodo::where('COD_PERIODO', '=', $periodo_inicio_id)->first();
        $periodofin = CONPeriodo::where('COD_PERIODO', '=', $periodo_fin_id)->first();

        $periodo_array = CONPeriodo::where('COD_ANIO', '=', $anio)
            ->where('COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
            ->where('CON.PERIODO.COD_MES', '>=', $periodoinicio->COD_MES)
            ->where('CON.PERIODO.COD_MES', '<=', $periodofin->COD_MES)
            ->pluck('COD_PERIODO')->toArray();


        $suma = WEBAsiento::join('WEB.asientomovimientos', 'WEB.asientomovimientos.COD_ASIENTO', '=', 'WEB.asientos.COD_ASIENTO')
            ->join('CON.PERIODO', 'CON.PERIODO.COD_PERIODO', '=', 'WEB.asientos.COD_PERIODO')
            ->where('WEB.asientos.COD_CATEGORIA_ESTADO_ASIENTO', '=', 'IACHTE0000000025')
            ->where('WEB.asientos.COD_ESTADO', '=', '1')
            ->where('WEB.asientomovimientos.COD_ESTADO ', '=', '1')
            ->where('WEB.asientos.COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
            ->whereIn('CON.PERIODO.COD_PERIODO', $periodo_array);


        $array_cuenta = $suma->select('TXT_CUENTA_CONTABLE')->distinct()->pluck('TXT_CUENTA_CONTABLE')->toArray();

        $listacuentacontable = $this->pc_lista_cuentas_contable_naturaleza_detallado_array_cuenta(Session::get('empresas_meta')->COD_EMPR, $anio, $array_cuenta);


        $funcion = $this;


        $titulo = 'RESULTADO-NATURALEZA-' . Session::get('empresas_meta')->NOM_EMPR;

        Excel::create($titulo, function ($excel) use ($listacuentacontable, $funcion, $anio, $array_cuenta, $periodo_array) {
            $excel->sheet('resultadonaturaleza', function ($sheet) use ($listacuentacontable, $funcion, $anio, $array_cuenta, $periodo_array) {
                $sheet->loadView('reporte/excel/listaresultadonaturaleza')->with('listacuentacontable', $listacuentacontable)
                    ->with('funcion', $funcion)
                    ->with('anio', $anio)
                    ->with('array_cuenta', $array_cuenta)
                    ->with('periodo_array', $periodo_array);
            });
        })->export('xls');*/

        set_time_limit(0);

        $anio = $request['anio'];
        $periodo_inicio_id = $request['periodo_inicio_id'];
        $periodo_fin_id = $request['periodo_fin_id'];
        $idopcion = $request['idopcion'];
        $reporte = $request['reporte'];

        $periodoinicio = CONPeriodo::where('COD_PERIODO', '=', $periodo_inicio_id)->first();
        $periodofin = CONPeriodo::where('COD_PERIODO', '=', $periodo_fin_id)->first();

        $periodo_array = CONPeriodo::where('COD_ANIO', '=', $anio)
            ->where('COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
            ->where('CON.PERIODO.COD_MES', '>=', $periodoinicio->COD_MES)
            ->where('CON.PERIODO.COD_MES', '<=', $periodofin->COD_MES)
            ->orderBy('COD_PERIODO', 'ASC')
            ->pluck('COD_PERIODO')->toArray();

        $listaperiodos = CONPeriodo::where('COD_ANIO', '=', $anio)
            ->where('COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
            ->where('CON.PERIODO.COD_MES', '>=', $periodoinicio->COD_MES)
            ->where('CON.PERIODO.COD_MES', '<=', $periodofin->COD_MES)
            ->orderBy('COD_PERIODO', 'ASC')
            ->get();

        $periodos = "";
        $contador = 0;

        foreach ($periodo_array as $periodo) {
            if ($contador == 0) {
                $periodos = $periodos . "'" . $periodo . "'";
            } else {
                $periodos = $periodos . ",'" . $periodo . "'";
            }
            $contador++;
        }

        /*
        $listacuentacontable = $this->generar_estado_resultado(Session::get('empresas_meta')->COD_EMPR, $periodos, 'F', '');
        $listacuentacontabledetalle = $this->generar_estado_resultado(Session::get('empresas_meta')->COD_EMPR, $periodos, 'F', 'D');

        $nombre = 'ESTADORESULTADO_FUNCION(' . Session::get('empresas_meta')->NOM_EMPR . ').xlsx';
        $path = storage_path('estadoresultado/funcion/' . $nombre);

        $this->llenarexcelestadoresultado($path, $listaperiodos, $listacuentacontable, $listacuentacontabledetalle);

        if (file_exists($path)) {
            return Response::download($path);
        }*/

        $textoalal = "";
        $ultimo = count($listaperiodos) - 1;

        \Carbon\Carbon::setLocale('es');
        setlocale(LC_TIME, 'es_ES.UTF-8'); // importante para que los meses salgan en español

        foreach ($listaperiodos as $index => $periodoaux) {
            $fecha = $periodoaux->FEC_INICIO; // viene como 2025-01-01
            $texto = \Carbon\Carbon::parse($fecha)->formatLocalized('%d de %B del %Y');
            $fecha2 = $periodoaux->FEC_FIN; // viene como 2025-01-01
            $texto2 = \Carbon\Carbon::parse($fecha2)->formatLocalized('%d de %B del %Y');
            if (0 === $index) {
                $textoalal = $textoalal . "Del " . $texto;
            }
            if ($index === $ultimo) {
                $textoalal = $textoalal . " Al " . $texto2;
            }
        }

        $textoacumulado = "Acumulado " . mb_convert_case(\Carbon\Carbon::parse($fecha2)->formatLocalized('%B %Y'), MB_CASE_TITLE, "UTF-8");

        $textoempresa = Session::get('empresas_meta')->NOM_EMPR;

        $letras = array("A", "B", "C", "D", "E", "F", "G", "H", "I", "J", "K", "L", "M", "N", "O", "P", "Q", "R", "S", "T", "U", "V", "W", "X", "Y", "Z", "AA", "AB", "AC", "AD");

        $listaestado= $this->generar_estado_resultado(Session::get('empresas_meta')->COD_EMPR, $periodos, 'N', '');

        $listaestadodetalle = $this->generar_estado_resultado(Session::get('empresas_meta')->COD_EMPR, $periodos, 'N', 'D');

        $nombre = 'ESTADO_RESULTADOS_NATURALEZA(' . $textoempresa . ')('. $textoalal . ')';

        Excel::create($nombre, function ($excel) use ($textoempresa, $textoalal, $listaperiodos, $letras, $textoacumulado, $listaestado, $listaestadodetalle) {
            $excel->sheet('EGyP', function ($sheet) use ($textoempresa, $textoalal, $listaperiodos, $letras, $textoacumulado, $listaestado) {
                $sheet->loadView('reporte/excel/contenedorestadoresultadosnaturaleza')->with('titulo', $textoempresa)
                    ->with('subtitulo', $textoalal)->with('periodos', $listaperiodos)->with('subtitulo02', $textoacumulado)->with('listacuentacontable', $listaestado);

                $sheet->setStyle([
                    'font' => [
                        'name' => 'Cambria',   // tu fuente
                        'size' => 10,          // tamaño
                    ]
                ]);

                $letramerge = $letras[count($listaperiodos) + 2];

                $sheet->mergeCells('A1:' . $letramerge . '1');
                $sheet->mergeCells('A2:' . $letramerge . '2');
                $sheet->mergeCells('A3:' . $letramerge . '3');
                $sheet->mergeCells('A4:' . $letramerge . '4');
                $sheet->mergeCells('A6:A7');

                $sheet->cell('A1:A4', function ($cell) {
                    $cell->setFont([
                        'bold' => true,
                        'italic' => true
                    ]);
                    $cell->setAlignment('center');
                });

                $letranumerica01 = $letras[1] . ':' . $letras[count($listaperiodos) + 2];

                $sheet->setColumnFormat([
                    $letranumerica01 => '#,##0.00',
                ]);

                foreach ($listaperiodos as $index01 => $periodoaux) {
                    $sheet->mergeCells($letras[$index01 + 1] . '6:' . $letras[$index01 + 1] . '7');
                    $sheet->cell($letras[$index01 + 1] . '6', function ($cell) {
                        $cell->setBorder('thin', 'thin', 'thin', 'thin'); // top bottom only
                        $cell->setFont([
                            'bold' => true
                        ]);
                        $cell->setAlignment('center', 'center'); // horizontal y vertical
                        $cell->setBackground('#D9D9D9'); // gris claro
                    });
                }

                $sheet->mergeCells($letras[count($listaperiodos) + 1] . '6:' . $letras[count($listaperiodos) + 2] . '6');
                $sheet->cell($letras[count($listaperiodos) + 1] . '6', function ($cell) {
                    $cell->setBorder('thin', 'thin', 'thin', 'thin'); // top bottom only
                    $cell->setFont([
                        'bold' => true
                    ]);
                    $cell->setAlignment('center');
                    $cell->setBackground('#D9D9D9'); // gris claro
                });

                $sheet->cell($letras[count($listaperiodos) + 1] . '7', function ($cell) {
                    $cell->setBorder('thin', 'thin', 'thin', 'thin'); // top bottom only
                    $cell->setFont([
                        'bold' => true
                    ]);
                    $cell->setAlignment('center');
                    $cell->setBackground('#D9D9D9'); // gris claro
                });

                $sheet->cell($letras[count($listaperiodos) + 2] . '7', function ($cell) {
                    $cell->setBorder('thin', 'thin', 'thin', 'thin'); // top bottom only
                    $cell->setFont([
                        'bold' => true
                    ]);
                    $cell->setAlignment('center');
                    $cell->setBackground('#D9D9D9'); // gris claro
                });

                $letratitulos01 = "A";

                foreach ($listaestado as $index => $pasivo) {
                    if (in_array($pasivo['IND_CAB'], ['B'], true)) {
                        $sheet->cell($letratitulos01 . ($index + 7), function ($cell) {
                            $cell->setBorder('thin', 'thin', 'thin', 'thin'); // top bottom only
                        });
                        $sheet->cell($letras[count($listaperiodos) + 1] . ($index + 7), function ($cell) {
                            $cell->setBorder('thin', 'thin', 'thin', 'thin'); // top bottom only
                        });

                        $sheet->cell($letras[count($listaperiodos) + 2] . ($index + 7), function ($cell) {
                            $cell->setBorder('thin', 'thin', 'thin', 'thin'); // top bottom only
                        });
                    } else {
                        $sheet->cell($letratitulos01 . ($index + 7), function ($cell) {
                            $cell->setBorder('thin', 'thin', 'thin', 'thin'); // top bottom only
                            $cell->setFont([
                                'bold' => true
                            ]);
                        });
                        $sheet->cell($letras[count($listaperiodos) + 1] . ($index + 7), function ($cell) {
                            $cell->setBorder('thin', 'thin', 'thin', 'thin'); // top bottom only
                            $cell->setFont([
                                'bold' => true
                            ]);
                        });

                        $sheet->cell($letras[count($listaperiodos) + 2] . ($index + 7), function ($cell) {
                            $cell->setBorder('thin', 'thin', 'thin', 'thin'); // top bottom only
                            $cell->setFont([
                                'bold' => true
                            ]);
                        });
                    }
                    if (in_array($pasivo['IND_CAB'], ['G'], true)) {
                        foreach ($listaperiodos as $index01 => $periodoaux) {
                            $sheet->cell($letras[$index01 + 1] . ($index + 7), function ($cell) {
                                $cell->setBorder('thin', 'thin', 'thin', 'thin'); // top bottom only
                                $cell->setFont([
                                    'bold' => true
                                ]);
                            });
                        }
                    } else {
                        foreach ($listaperiodos as $index01 => $periodoaux) {
                            $sheet->cell($letras[$index01 + 1] . ($index + 7), function ($cell) {
                                $cell->setBorder('thin', 'thin', 'thin', 'thin'); // top bottom only
                            });
                        }
                    }

                }

            });

            $excel->sheet('Anexo EGyP', function ($sheet) use ($textoempresa, $textoalal, $listaperiodos, $letras, $textoacumulado, $listaestadodetalle) {
                $sheet->loadView('reporte/excel/contenedorestadoresultadosdetallenaturaleza')->with('titulo', $textoempresa)
                    ->with('subtitulo', $textoalal)->with('periodos', $listaperiodos)->with('subtitulo02', $textoacumulado)->with('listacuentacontable', $listaestadodetalle);

                $sheet->setStyle([
                    'font' => [
                        'name' => 'Cambria',   // tu fuente
                        'size' => 10,          // tamaño
                    ]
                ]);

                $letramerge = $letras[count($listaperiodos) + 1];

                $sheet->mergeCells('A1:' . $letramerge . '1');
                $sheet->mergeCells('A2:' . $letramerge . '2');
                $sheet->mergeCells('A3:' . $letramerge . '3');
                $sheet->mergeCells('A4:' . $letramerge . '4');

                $sheet->cell('A1:A4', function ($cell) {
                    $cell->setFont([
                        'bold' => true,
                        'italic' => true
                    ]);
                    $cell->setAlignment('center');
                });

                $letranumerica01 = $letras[1] . ':' . $letras[count($listaperiodos) + 1];

                $sheet->setColumnFormat([
                    $letranumerica01 => '#,##0.00',
                ]);

            });

        })->export('xlsx');


    }

    public function actionGestionResultadoFuncion($idopcion)
    {

        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Ver');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/
        View::share('titulo', 'Estado de resultado por Función');
        $sel_periodo = '';

        $anio = $this->anio;
        $array_anio_pc = $this->pc_array_anio_cuentas_contable(Session::get('empresas_meta')->COD_EMPR);
        $combo_anio_pc = $this->gn_generacion_combo_array('Seleccione año', '', $array_anio_pc);

        $combo_periodo = $this->gn_combo_periodo_xanio_xempresa($anio, Session::get('empresas_meta')->COD_EMPR, '', 'Seleccione periodo');
        $funcion = $this;
        $lista_situacion_fin = array();


        return View::make('reporte/resultadofuncion',
            [
                'combo_anio_pc' => $combo_anio_pc,
                'combo_periodo' => $combo_periodo,
                'anio' => $anio,
                'sel_periodo' => $sel_periodo,

                'idopcion' => $idopcion,
                'funcion' => $funcion,
                'lista_situacion_fin' => $lista_situacion_fin,
            ]);
    }


    public function actionAjaxBuscarResultadoFuncion(Request $request)
    {
        /*
        $anio = $request['anio'];
        $periodo_inicio_id = $request['periodo_inicio_id'];
        $periodo_fin_id = $request['periodo_fin_id'];
        $idopcion = $request['idopcion'];

        $periodoinicio = CONPeriodo::where('COD_PERIODO', '=', $periodo_inicio_id)->first();
        $periodofin = CONPeriodo::where('COD_PERIODO', '=', $periodo_fin_id)->first();

        $periodo_array = CONPeriodo::where('COD_ANIO', '=', $anio)
            ->where('COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
            ->where('CON.PERIODO.COD_MES', '>=', $periodoinicio->COD_MES)
            ->where('CON.PERIODO.COD_MES', '<=', $periodofin->COD_MES)
            ->pluck('COD_PERIODO')->toArray();


        $suma = WEBAsiento::join('WEB.asientomovimientos', 'WEB.asientomovimientos.COD_ASIENTO', '=', 'WEB.asientos.COD_ASIENTO')
            ->join('CON.PERIODO', 'CON.PERIODO.COD_PERIODO', '=', 'WEB.asientos.COD_PERIODO')
            ->where('WEB.asientos.COD_CATEGORIA_ESTADO_ASIENTO', '=', 'IACHTE0000000025')
            ->where('WEB.asientos.COD_ESTADO', '=', '1')
            ->where('WEB.asientomovimientos.COD_ESTADO ', '=', '1')
            ->where('WEB.asientos.COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
            ->whereIn('CON.PERIODO.COD_PERIODO', $periodo_array);


        $array_cuenta = $suma->select('TXT_CUENTA_CONTABLE')->distinct()->pluck('TXT_CUENTA_CONTABLE')->toArray();

        $listacuentacontable = $this->pc_lista_cuentas_contable_funcion_detallado_array_cuenta(Session::get('empresas_meta')->COD_EMPR, $anio, $array_cuenta);


        $funcion = $this;

        return View::make('reporte/ajax/alistaresultadofuncion',
            [
                'listacuentacontable' => $listacuentacontable,
                'periodo_inicio_id' => $periodo_inicio_id,
                'periodo_fin_id' => $periodo_fin_id,
                'idopcion' => $idopcion,
                'suma' => $suma,
                'funcion' => $funcion,
                'array_cuenta' => $array_cuenta,
                'periodo_array' => $periodo_array,
                'anio' => $anio,
                'ajax' => true,
            ]);
        */

        set_time_limit(0);

        $anio = $request['anio'];
        $periodo_inicio_id = $request['periodo_inicio_id'];
        $periodo_fin_id = $request['periodo_fin_id'];
        $idopcion = $request['idopcion'];

        $periodoinicio = CONPeriodo::where('COD_PERIODO', '=', $periodo_inicio_id)->first();
        $periodofin = CONPeriodo::where('COD_PERIODO', '=', $periodo_fin_id)->first();

        $periodo_array = CONPeriodo::where('COD_ANIO', '=', $anio)
            ->where('COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
            ->where('CON.PERIODO.COD_MES', '>=', $periodoinicio->COD_MES)
            ->where('CON.PERIODO.COD_MES', '<=', $periodofin->COD_MES)
            ->orderBy('COD_PERIODO', 'ASC')
            ->pluck('COD_PERIODO')->toArray();

        $listaperiodos = CONPeriodo::where('COD_ANIO', '=', $anio)
            ->where('COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
            ->where('CON.PERIODO.COD_MES', '>=', $periodoinicio->COD_MES)
            ->where('CON.PERIODO.COD_MES', '<=', $periodofin->COD_MES)
            ->orderBy('COD_PERIODO', 'ASC')
            ->get();

        $periodos = "";
        $contador = 0;

        foreach ($periodo_array as $periodo) {
            if ($contador == 0) {
                $periodos = $periodos . "'" . $periodo . "'";
            } else {
                $periodos = $periodos . ",'" . $periodo . "'";
            }
            $contador++;
        }

        $funcion = $this;

        $listacuentacontable = $this->generar_estado_resultado(Session::get('empresas_meta')->COD_EMPR, $periodos, 'F', '');

        //dd($listacuentacontable);

        return View::make('reporte/ajax/alistaresultadofuncion',
            [
                'listacuentacontable' => $listacuentacontable,
                'listaperiodo' => $listaperiodos,
                'periodo_inicio_id' => $periodo_inicio_id,
                'periodo_fin_id' => $periodo_fin_id,
                'idopcion' => $idopcion,
                'funcion' => $funcion,
                'ajax' => true
            ]);

    }

    public function actionAjaxGenerarEstadoResultados(Request $request)
    {
        set_time_limit(0);

        $anio = $request['anio'];
        $periodo_inicio_id = $request['periodo_inicio_id'];
        $periodo_fin_id = $request['periodo_fin_id'];

        if (empty($anio) || empty($periodo_inicio_id) || empty($periodo_fin_id)) {
            return response()->json([
                'error' => true,
                'mensaje' => 'Por favor seleccione el Año, Periodo Inicio y Periodo Fin.'
            ]);
        }

        $periodoinicio = CONPeriodo::where('COD_PERIODO', '=', $periodo_inicio_id)->first();
        $periodofin = CONPeriodo::where('COD_PERIODO', '=', $periodo_fin_id)->first();

        if (!$periodoinicio || !$periodofin) {
            return response()->json([
                'error' => true,
                'mensaje' => 'Periodos seleccionados no válidos.'
            ]);
        }

        $periodo_array = CONPeriodo::where('COD_ANIO', '=', $anio)
            ->where('COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
            ->where('CON.PERIODO.COD_MES', '>=', $periodoinicio->COD_MES)
            ->where('CON.PERIODO.COD_MES', '<=', $periodofin->COD_MES)
            ->orderBy('COD_PERIODO', 'ASC')
            ->pluck('COD_PERIODO')->toArray();

        if (empty($periodo_array)) {
            return response()->json([
                'error' => true,
                'mensaje' => 'No se encontraron periodos en el rango seleccionado.'
            ]);
        }

        $cadena_periodo = implode(',', $periodo_array);
        $cod_empresa = Session::get('empresas_meta')->COD_EMPR;

        try {
            DB::statement("EXEC WEB.CREAR_ESTADO_DE_RESULTADOS_V2 
                @CADENA_PERIODO = ?,
                @COD_EMPRESA = ?,
                @CLASE_REPORTE = 'ALL',
                @TIPO_REPORTE = 'ALL',
                @COD_ANIO = ?", [
                $cadena_periodo,
                $cod_empresa,
                (int)$anio
            ]);

            return response()->json([
                'error' => false,
                'mensaje' => 'Estado de Resultados generado correctamente.'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => true,
                'mensaje' => 'Error al generar el Estado de Resultados: ' . $e->getMessage()
            ]);
        }
    }

    public function actionAjaxGenerarSituacionFinanciera(Request $request)
    {
        set_time_limit(0);

        $anio = $request['anio'];
        $periodo_inicio_id = $request['periodo_inicio_id'];
        $periodo_fin_id = $request['periodo_fin_id'];

        if (empty($anio) || empty($periodo_inicio_id) || empty($periodo_fin_id)) {
            return response()->json([
                'error' => true,
                'mensaje' => 'Por favor seleccione el Año, Periodo Inicio y Periodo Fin.'
            ]);
        }

        $periodoinicio = CONPeriodo::where('COD_PERIODO', '=', $periodo_inicio_id)->first();
        $periodofin = CONPeriodo::where('COD_PERIODO', '=', $periodo_fin_id)->first();

        if (!$periodoinicio || !$periodofin) {
            return response()->json([
                'error' => true,
                'mensaje' => 'Periodos seleccionados no válidos.'
            ]);
        }

        $periodo_array = CONPeriodo::where('COD_ANIO', '=', $anio)
            ->where('COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
            ->where('CON.PERIODO.COD_MES', '>=', $periodoinicio->COD_MES)
            ->where('CON.PERIODO.COD_MES', '<=', $periodofin->COD_MES)
            ->orderBy('COD_PERIODO', 'ASC')
            ->pluck('COD_PERIODO')->toArray();

        if (empty($periodo_array)) {
            return response()->json([
                'error' => true,
                'mensaje' => 'No se encontraron periodos en el rango seleccionado.'
            ]);
        }

        $cadena_periodo = implode(',', $periodo_array);
        $cod_empresa = Session::get('empresas_meta')->COD_EMPR;

        try {
            DB::statement("EXEC WEB.CREAR_ESTADO_FINANCIERO_AUXILIAR_V2 
                @CADENA_PERIODO = ?,
                @COD_EMPRESA = ?,
                @COD_ANIO = ?", [
                $cadena_periodo,
                $cod_empresa,
                (int)$anio
            ]);

            return response()->json([
                'error' => false,
                'mensaje' => 'Estado de Situación Financiera generado correctamente.'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => true,
                'mensaje' => 'Error al generar el Estado de Situación Financiera: ' . $e->getMessage()
            ]);
        }
    }


    public function actionAjaxBuscarIngresosMensuales(Request $request)
    {

        $anio = $request['anio'];
        $periodo_inicio_id = $request['periodo_inicio_id'];
        $periodo_fin_id = $request['periodo_fin_id'];
        $moneda_id = $request['moneda_id'];
        $cuenta_inicio_id = $request['cuenta_inicio_id'];
        $cuenta_fin_id = $request['cuenta_fin_id'];

        $ingresosmensuales = $this->rp_ingresos_mensuales($anio, $periodo_inicio_id, $periodo_fin_id, $moneda_id, $cuenta_inicio_id, $cuenta_fin_id);
        //dd($ingresosmensuales);

        $periodoinicio = CONPeriodo::where('COD_PERIODO', '=', $periodo_inicio_id)->first();
        $periodofin = CONPeriodo::where('COD_PERIODO', '=', $periodo_fin_id)->first();

        $lista_periodo = CONPeriodo::where('COD_ANIO', '=', $anio)
            ->where('COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
            ->where('CON.PERIODO.COD_MES', '>=', $periodoinicio->COD_MES)
            ->where('CON.PERIODO.COD_MES', '<=', $periodofin->COD_MES)
            ->get();

        return View::make('reporte/ajax/alistaingresosmensuales',
            [
                'ingresosmensuales' => $ingresosmensuales,
                'lista_periodo' => $lista_periodo,
                'ajax' => true,
            ]);


    }


    public function actionGestionIngresosMensuales($idopcion)
    {

        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Ver');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/
        View::share('titulo', 'Consulta de ingresos mensuales');
        $sel_periodo = '';

        $anio = $this->anio;
        $array_anio_pc = $this->pc_array_anio_cuentas_contable(Session::get('empresas_meta')->COD_EMPR);
        $combo_anio_pc = $this->gn_generacion_combo_array('Seleccione año', '', $array_anio_pc);

        $combo_periodo = $this->gn_combo_periodo_xanio_xempresa($anio, Session::get('empresas_meta')->COD_EMPR, '', 'Seleccione periodo');
        $combo_moneda = $this->gn_generacion_combo_categoria('MONEDA', 'Seleccione moneda', '');

        $array_cuenta = $this->pc_array_nro_cuentas_nombre_xnivel(Session::get('empresas_meta')->COD_EMPR, 2, $anio);
        $combo_cuenta = $this->gn_generacion_combo_array('Seleccione cuenta contable', '', $array_cuenta);


        $funcion = $this;
        $lista_ingresos_mensual = array();

        return View::make('reporte/ingresosmensuales',
            [
                'combo_anio_pc' => $combo_anio_pc,
                'combo_periodo' => $combo_periodo,
                'combo_moneda' => $combo_moneda,
                'combo_cuenta' => $combo_cuenta,


                'anio' => $anio,
                'sel_periodo' => $sel_periodo,

                'idopcion' => $idopcion,
                'funcion' => $funcion,
                'lista_ingresos_mensual' => $lista_ingresos_mensual,
            ]);
    }


    public function actionGestionSituacionFinanciera($idopcion)
    {

        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Ver');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/
        View::share('titulo', 'Estado de situación financiera');
        $sel_periodo = '';


        $anio = $this->anio;
        $array_anio_pc = $this->pc_array_anio_cuentas_contable(Session::get('empresas_meta')->COD_EMPR);
        $combo_anio_pc = $this->gn_generacion_combo_array('Seleccione año', '', $array_anio_pc);

        $combo_periodo = $this->gn_combo_periodo_xanio_xempresa($anio, Session::get('empresas_meta')->COD_EMPR, '', 'Seleccione periodo');
        $funcion = $this;
        $lista_situacion_fin = array();

        $combo_reporte = array('DETALLADO' => 'DETALLADO', 'CONSOLIDADO' => 'CONSOLIDADO');


        return View::make('reporte/situacionfinanciera',
            [
                'combo_anio_pc' => $combo_anio_pc,
                'combo_periodo' => $combo_periodo,
                'combo_reporte' => $combo_reporte,
                'anio' => $anio,
                'sel_periodo' => $sel_periodo,
                'idopcion' => $idopcion,
                'funcion' => $funcion,
                'lista_situacion_fin' => $lista_situacion_fin,
            ]);
    }

    public function actionGestionSituacionFinancieraNuevo($idopcion)
    {

        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Ver');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/
        View::share('titulo', 'Estado de situación financiera Nuevo');
        $sel_periodo = '';


        $anio = $this->anio;
        $array_anio_pc = $this->pc_array_anio_cuentas_contable(Session::get('empresas_meta')->COD_EMPR);
        $combo_anio_pc = $this->gn_generacion_combo_array('Seleccione año', '', $array_anio_pc);

        $combo_periodo = $this->gn_combo_periodo_xanio_xempresa($anio, Session::get('empresas_meta')->COD_EMPR, '', 'Seleccione periodo');
        $funcion = $this;
        $lista_situacion_fin = array();

        $combo_reporte = array('DETALLADO' => 'DETALLADO', 'CONSOLIDADO' => 'CONSOLIDADO');


        return View::make('reporte/situacionfinancieranuevo',
            [
                'combo_anio_pc' => $combo_anio_pc,
                'combo_periodo' => $combo_periodo,
                'combo_reporte' => $combo_reporte,
                'anio' => $anio,
                'sel_periodo' => $sel_periodo,
                'idopcion' => $idopcion,
                'funcion' => $funcion,
                'lista_situacion_fin' => $lista_situacion_fin,
            ]);
    }

    public function actionGestionSituacionFinancieraOperativo($idopcion)
    {

        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Ver');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/
        View::share('titulo', 'Estado de situación financiera');
        $sel_periodo = '';


        $anio = $this->anio;
        $array_anio_pc = $this->pc_array_anio_cuentas_contable(Session::get('empresas_meta')->COD_EMPR);
        $combo_anio_pc = $this->gn_generacion_combo_array('Seleccione año', '', $array_anio_pc);

        $combo_periodo = $this->gn_combo_periodo_xanio_xempresa($anio, Session::get('empresas_meta')->COD_EMPR, '', 'Seleccione periodo');
        $funcion = $this;
        $lista_situacion_fin = array();

        $combo_reporte = array('DETALLADO' => 'DETALLADO', 'CONSOLIDADO' => 'CONSOLIDADO');


        return View::make('reporte/situacionfinancieraoperativo',
            [
                'combo_anio_pc' => $combo_anio_pc,
                'combo_periodo' => $combo_periodo,
                'combo_reporte' => $combo_reporte,
                'anio' => $anio,
                'sel_periodo' => $sel_periodo,
                'idopcion' => $idopcion,
                'funcion' => $funcion,
                'lista_situacion_fin' => $lista_situacion_fin,
            ]);
    }

    public function actionCompararSituacionFinancieraOperativo($idopcion)
    {

        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Ver');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/
        View::share('titulo', 'Estado de situación financiera');
        $sel_periodo = '';


        $anio = $this->anio;
        $array_anio_pc = $this->pc_array_anio_cuentas_contable(Session::get('empresas_meta')->COD_EMPR);
        $combo_anio_pc = $this->gn_generacion_combo_array('Seleccione año', '', $array_anio_pc);

        $combo_periodo = $this->gn_combo_periodo_xanio_xempresa($anio, Session::get('empresas_meta')->COD_EMPR, '', 'Seleccione periodo');
        $funcion = $this;
        $lista_situacion_fin = array();

        $combo_reporte = array('DETALLADO' => 'DETALLADO', 'CONSOLIDADO' => 'CONSOLIDADO');


        return View::make('reporte/situacionfinancieraoperativocomparacion',
            [
                'combo_anio_pc' => $combo_anio_pc,
                'combo_periodo' => $combo_periodo,
                'combo_reporte' => $combo_reporte,
                'anio' => $anio,
                'sel_periodo' => $sel_periodo,
                'idopcion' => $idopcion,
                'funcion' => $funcion,
                'lista_situacion_fin' => $lista_situacion_fin,
            ]);
    }

    public function actionAjaxBuscarSituacionFinanciera(Request $request)
    {

        set_time_limit(0);
        ini_set("memory_limit", -1);
        ini_set('max_execution_time', 0);

        $anio = $request['anio'];
        $periodo_inicio_id = $request['periodo_inicio_id'];
        $periodo_fin_id = $request['periodo_fin_id'];
        $idopcion = $request['idopcion'];
        $reporte = $request['reporte'];

        $periodoinicio = CONPeriodo::where('COD_PERIODO', '=', $periodo_inicio_id)->first();
        $periodofin = CONPeriodo::where('COD_PERIODO', '=', $periodo_fin_id)->first();

        $periodo_array = CONPeriodo::where('COD_ANIO', '=', $anio)
            ->where('COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
            ->where('CON.PERIODO.COD_MES', '>=', $periodoinicio->COD_MES)
            ->where('CON.PERIODO.COD_MES', '<=', $periodofin->COD_MES)
            ->orderBy('COD_PERIODO', 'ASC')
            ->pluck('COD_PERIODO')->toArray();

        $listaperiodos = CONPeriodo::where('COD_ANIO', '=', $anio)
            ->where('COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
            ->where('CON.PERIODO.COD_MES', '>=', $periodoinicio->COD_MES)
            ->where('CON.PERIODO.COD_MES', '<=', $periodofin->COD_MES)
            ->orderBy('COD_PERIODO', 'ASC')
            ->get();

        /*
        $suma = WEBAsiento::join('WEB.asientomovimientos', 'WEB.asientomovimientos.COD_ASIENTO', '=', 'WEB.asientos.COD_ASIENTO')
            ->join('CON.PERIODO', 'CON.PERIODO.COD_PERIODO', '=', 'WEB.asientos.COD_PERIODO')
            ->where('WEB.asientos.COD_CATEGORIA_ESTADO_ASIENTO', '=', 'IACHTE0000000025')
            ->where('WEB.asientos.COD_ESTADO', '=', '1')
            ->where('WEB.asientomovimientos.COD_ESTADO ', '=', '1')
            ->where('WEB.asientos.COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
            ->whereIn('CON.PERIODO.COD_PERIODO', $periodo_array);

        //DD($suma);

        $array_cuenta = $suma->select('TXT_CUENTA_CONTABLE')->distinct()->pluck('TXT_CUENTA_CONTABLE')->toArray();

        //DD($array_cuenta);

        $listacuentacontable = $this->pc_lista_cuentas_contable_balance_detallado_array_cuenta(Session::get('empresas_meta')->COD_EMPR, $anio, $array_cuenta);

        //DD($listacuentacontable);

        $sumat = WEBAsiento::join('WEB.asientomovimientos', 'WEB.asientomovimientos.COD_ASIENTO', '=', 'WEB.asientos.COD_ASIENTO')
            ->join('CON.PERIODO', 'CON.PERIODO.COD_PERIODO', '=', 'WEB.asientos.COD_PERIODO')
            ->join('WEB.cuentacontables', 'WEB.cuentacontables.id', '=', 'WEB.asientomovimientos.COD_CUENTA_CONTABLE')
            ->leftJoin('CMP.CATEGORIA AS TC', 'TC.COD_CATEGORIA', '=', 'WEB.cuentacontables.tipo_cuenta_categoria_id')
            ->leftJoin('CMP.CATEGORIA AS BTC', 'BTC.COD_CATEGORIA', '=', 'WEB.cuentacontables.tipo_cuenta_balance_id')
            ->where('WEB.asientos.COD_CATEGORIA_ESTADO_ASIENTO', '=', 'IACHTE0000000025')
            ->where('WEB.asientos.COD_ESTADO', '=', '1')
            ->where('WEB.asientomovimientos.COD_ESTADO', '=', '1')
            ->where('WEB.asientos.COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
            ->whereIn('CON.PERIODO.COD_PERIODO', $periodo_array)
            ->selectRaw('WEB.asientomovimientos.*,
	    										 WEB.asientos.*,
	    										 CON.PERIODO.*,
	    										 SUBSTRING(WEB.asientomovimientos.TXT_CUENTA_CONTABLE, 1, 2) as GRUPO,
	    										 TC.NOM_CATEGORIA AS tipo_cuenta,
	    										 TC.COD_CATEGORIA AS tipo_cuenta_id,
	    										 BTC.NOM_CATEGORIA AS tipo_cuenta_balance,
	    										 BTC.COD_CATEGORIA AS tipo_cuenta_balance_id
	    										 ')
            //->toJson();
            ->offset(0)->limit(10000)->get();
*/

        /*join('WEB.asientomovimientos', 'WEB.asientomovimientos.COD_ASIENTO', '=', 'WEB.asientos.COD_ASIENTO')
            ->join('CON.PERIODO', 'CON.PERIODO.COD_PERIODO', '=', 'WEB.asientos.COD_PERIODO')
            ->join('WEB.cuentacontables', 'WEB.cuentacontables.id', '=', 'WEB.asientomovimientos.COD_CUENTA_CONTABLE')
            ->leftJoin('CMP.CATEGORIA AS TC', 'TC.COD_CATEGORIA', '=', 'WEB.cuentacontables.tipo_cuenta_categoria_id')
            ->leftJoin('CMP.CATEGORIA AS BTC', 'BTC.COD_CATEGORIA', '=', 'WEB.cuentacontables.tipo_cuenta_balance_id')
            ->where('WEB.asientos.COD_CATEGORIA_ESTADO_ASIENTO', '=', 'IACHTE0000000025')
            ->where('WEB.asientos.COD_ESTADO', '=', '1')
            ->where('WEB.asientomovimientos.COD_ESTADO', '=', '1')
            //->where('WEB.asientos.COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
            //->whereIn('CON.PERIODO.COD_PERIODO', $periodo_array)
            ->selectRaw('WEB.asientomovimientos.*,
	    										 WEB.asientos.*,
	    										 CON.PERIODO.*,
	    										 SUBSTRING(WEB.asientomovimientos.TXT_CUENTA_CONTABLE, 1, 2) as GRUPO,
	    										 TC.NOM_CATEGORIA AS tipo_cuenta,
	    										 BTC.NOM_CATEGORIA AS tipo_cuenta_balance,
	    										 TC.COD_CATEGORIA AS tipo_cuenta_id,
	    										 BTC.COD_CATEGORIA AS tipo_cuenta_balance_id')
            ->get();*/

        //DD($listaperiodos);

        $periodos = "";
        $contador = 0;

        foreach ($periodo_array as $periodo) {
            if ($contador == 0) {
                $periodos = $periodos . "'" . $periodo . "'";
            } else {
                $periodos = $periodos . ",'" . $periodo . "'";
            }
            $contador++;
        }

        $funcion = $this;

        if ($reporte == 'DETALLADO') {

            //$listacuentacontabledetalle = $this->generar_estado_situacion_financiera(Session::get('empresas_meta')->COD_EMPR, $periodos, 'Z');
            //$listacuentacontabledetallea = $this->generar_estado_situacion_financiera(Session::get('empresas_meta')->COD_EMPR, $periodos, 'X');
            $listacuentacontable = $this->generar_estado_situacion_financiera(Session::get('empresas_meta')->COD_EMPR, $periodos, 'D');//C

            return View::make('reporte/ajax/alistasituacionfinancieraa',
                [
                    'listacuentacontable' => $listacuentacontable,
                    //'listacuentacontabledetalle' => $listacuentacontabledetalle,
                    //'listacuentacontabledetallecabecera' => $listacuentacontabledetallea,
                    'listaperiodo' => $listaperiodos,
                    'periodo_inicio_id' => $periodo_inicio_id,
                    'periodo_fin_id' => $periodo_fin_id,
                    'idopcion' => $idopcion,
                    //'suma' => $suma,
                    //'sumat' => $sumat,
                    'funcion' => $funcion,
                    'ajax' => true,
                ]);

        } else {

            $listacuentacontable = $this->generar_estado_situacion_financiera(Session::get('empresas_meta')->COD_EMPR, $periodos, '');//C

            return View::make('reporte/ajax/alistasituacionfinancieraconsolidadoa',
                [
                    'listacuentacontable' => $listacuentacontable,
                    'listaperiodo' => $listaperiodos,
                    'periodo_inicio_id' => $periodo_inicio_id,
                    'periodo_fin_id' => $periodo_fin_id,
                    'idopcion' => $idopcion,
                    //'suma' => $suma,
                    //'sumat' => $sumat,
                    'funcion' => $funcion,
                    'ajax' => true,
                ]);


        }


    }

    public function actionAjaxBuscarSituacionFinancieraNuevo(Request $request)
    {

        set_time_limit(0);
        ini_set("memory_limit", -1);
        ini_set('max_execution_time', 0);

        $anio = $request['anio'];
        $periodo_inicio_id = $request['periodo_inicio_id'];
        $periodo_fin_id = $request['periodo_fin_id'];
        $idopcion = $request['idopcion'];
        $reporte = $request['reporte'];

        $periodoinicio = CONPeriodo::where('COD_PERIODO', '=', $periodo_inicio_id)->first();
        $periodofin = CONPeriodo::where('COD_PERIODO', '=', $periodo_fin_id)->first();

        $periodo_array = CONPeriodo::where('COD_ANIO', '=', $anio)
            ->where('COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
            ->where('CON.PERIODO.COD_MES', '>=', $periodoinicio->COD_MES)
            ->where('CON.PERIODO.COD_MES', '<=', $periodofin->COD_MES)
            ->orderBy('COD_PERIODO', 'ASC')
            ->pluck('COD_PERIODO')->toArray();

        $listaperiodos = CONPeriodo::where('COD_ANIO', '=', $anio)
            ->where('COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
            ->where('CON.PERIODO.COD_MES', '>=', $periodoinicio->COD_MES)
            ->where('CON.PERIODO.COD_MES', '<=', $periodofin->COD_MES)
            ->orderBy('COD_PERIODO', 'ASC')
            ->get();

        $periodos = "";
        $contador = 0;

        foreach ($periodo_array as $periodo) {
            if ($contador == 0) {
                $periodos = $periodos . "'" . $periodo . "'";
            } else {
                $periodos = $periodos . ",'" . $periodo . "'";
            }
            $contador++;
        }

        $funcion = $this;

        if ($reporte == 'DETALLADO') {

            $periodos_list = implode(',', $periodo_array);

            $listacuentacontable = \DB::select('EXEC sp_GetMovimientosCuentas 
                @empresa_id = ?, 
                @anio = ?, 
                @periodos_list = ?',
                [
                    Session::get('empresas_meta')->COD_EMPR,
                    (int)$anio,
                    $periodos_list
                ]
            );

            return View::make('reporte/ajax/alistasituacionfinancieranuevodetallado',
                [
                    'listacuentacontable' => $listacuentacontable,
                    'listaperiodo' => $listaperiodos,
                    'periodo_inicio_id' => $periodo_inicio_id,
                    'periodo_fin_id' => $periodo_fin_id,
                    'idopcion' => $idopcion,
                    'funcion' => $funcion,
                    'ajax' => true,
                ]);

        } else {

            $listacuentacontable = $this->generar_estado_situacion_financiera(Session::get('empresas_meta')->COD_EMPR, $periodos, '');//C

            return View::make('reporte/ajax/alistasituacionfinancieraconsolidadoa',
                [
                    'listacuentacontable' => $listacuentacontable,
                    'listaperiodo' => $listaperiodos,
                    'periodo_inicio_id' => $periodo_inicio_id,
                    'periodo_fin_id' => $periodo_fin_id,
                    'idopcion' => $idopcion,
                    'funcion' => $funcion,
                    'ajax' => true,
                ]);


        }


    }


    public function actionSituacionFinancieraExcelNuevo(Request $request)
    {
        set_time_limit(0);

        $anio = $request['anio'];
        $periodo_inicio_id = $request['periodo_inicio_id'];
        $periodo_fin_id = $request['periodo_fin_id'];
        $idopcion = $request['idopcion'];
        $reporte = $request['reporte'];

        $periodoinicio = CONPeriodo::where('COD_PERIODO', '=', $periodo_inicio_id)->first();
        $periodofin = CONPeriodo::where('COD_PERIODO', '=', $periodo_fin_id)->first();

        $periodo_array = CONPeriodo::where('COD_ANIO', '=', $anio)
            ->where('COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
            ->where('CON.PERIODO.COD_MES', '>=', $periodoinicio->COD_MES)
            ->where('CON.PERIODO.COD_MES', '<=', $periodofin->COD_MES)
            ->orderBy('COD_PERIODO', 'ASC')
            ->pluck('COD_PERIODO')->toArray();

        $listaperiodos = CONPeriodo::where('COD_ANIO', '=', $anio)
            ->where('COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
            ->where('CON.PERIODO.COD_MES', '>=', $periodoinicio->COD_MES)
            ->where('CON.PERIODO.COD_MES', '<=', $periodofin->COD_MES)
            ->orderBy('COD_PERIODO', 'ASC')
            ->get();

        $periodos = "";
        $contador = 0;

        foreach ($periodo_array as $periodo) {
            if ($contador == 0) {
                $periodos = $periodos . "'" . $periodo . "'";
            } else {
                $periodos = $periodos . ",'" . $periodo . "'";
            }
            $contador++;
        }

        $textoalal = "";
        $ultimo = count($listaperiodos) - 1;

        \Carbon\Carbon::setLocale('es');
        setlocale(LC_TIME, 'es_ES.UTF-8'); // importante para que los meses salgan en español

        foreach ($listaperiodos as $index => $periodoaux) {
            $fecha = $periodoaux->FEC_INICIO; // viene como 2025-01-01
            $texto = \Carbon\Carbon::parse($fecha)->formatLocalized('%d de %B del %Y');
            $fecha2 = $periodoaux->FEC_FIN; // viene como 2025-01-01
            $texto2 = \Carbon\Carbon::parse($fecha2)->formatLocalized('%d de %B del %Y');
            if (0 === $index) {
                $textoalal = $textoalal . "Del " . $texto;
            }
            if ($index === $ultimo) {
                $textoalal = $textoalal . " Al " . $texto2;
            }
        }

        $textoacumulado = "Acumulado " . mb_convert_case(\Carbon\Carbon::parse($fecha2)->formatLocalized('%B %Y'), MB_CASE_TITLE, "UTF-8");

        $textoempresa = Session::get('empresas_meta')->NOM_EMPR;

        if ($reporte == 'DETALLADO') {

            $periodos_list = implode(',', $periodo_array);

            $listacuentacontable = \DB::select('EXEC sp_GetMovimientosCuentas 
                @empresa_id = ?, 
                @anio = ?, 
                @periodos_list = ?',
                [
                    Session::get('empresas_meta')->COD_EMPR,
                    (int)$anio,
                    $periodos_list
                ]
            );

            $nombre = 'SITUACION_FINANCIERA_DETALLADO(' . Session::get('empresas_meta')->NOM_EMPR . ')';

            return Excel::create($nombre, function ($excel) use ($textoempresa, $textoalal, $listaperiodos, $listacuentacontable) {
                $excel->sheet('Detallado', function ($sheet) use ($textoempresa, $textoalal, $listaperiodos, $listacuentacontable) {
                    $sheet->loadView('reporte/excel/situacionfinancieranuevodetalle_excel')->with('titulo', $textoempresa)
                        ->with('subtitulo', $textoalal)
                        ->with('periodos', $listaperiodos)
                        ->with('listacuentacontable', $listacuentacontable);

                    $sheet->setStyle([
                        'font' => [
                            'name' => 'Inter',
                            'size' => 10,
                        ]
                    ]);

                    $sheet->setColumnFormat([
                        'B:B' => '#,##0.00',
                    ]);
                });
            })->export('xlsx');
        }

        $letras = array("A", "B", "C", "D", "E", "F", "G", "H", "I", "J", "K", "L", "M", "N", "O", "P", "Q", "R", "S", "T", "U", "V", "W", "X", "Y", "Z", "AA", "AB", "AC", "AD");

        $listaestado= $this->generar_estado_resultado(Session::get('empresas_meta')->COD_EMPR, $periodos, 'F', '');

        $listaestadodetalle = $this->generar_estado_resultado(Session::get('empresas_meta')->COD_EMPR, $periodos, 'F', 'D');

        $lista = $this->generar_estado_situacion_financiera(Session::get('empresas_meta')->COD_EMPR, $periodos, '');
        $listacuentacontable = $lista;

        $activos = array();
        $pasivos = array();
        $activosaux = array();
        $pasivosaux = array();
        $listacuentacontablefinal = array();
        $currentD = null;

        foreach ($listacuentacontable as $index => $cuentacontable) {
            // Validar el anterior IND_CAB: si venimos de 'E' y ahora pasamos a 'D', 'F', 'G', 'H',
            // se emite el subtotal de la sección 'E' que acaba de terminar, usando $currentD
            if ($index > 0 && $listacuentacontable[$index - 1]['IND_CAB'] === 'E' && in_array($cuentacontable['IND_CAB'], ['D', 'F', 'G', 'H'], true)) {
                if ($currentD) {
                    $ultimoD = $currentD;
                    $ultimoD['TITULO'] = "";
                    $ultimoD['IND_CAB'] = "F";

                    $aux = array("INDICADOR" => "0.0000000000000000",
                        "IND_CAB" => "D",
                        "TITULO" => "");
                    foreach ($listaperiodos as $periodoaux) {
                        $aux[$periodoaux->COD_PERIODO] = "0";
                    }

                    // Guardarlo en tu lista final
                    $listacuentacontablefinal[] = $ultimoD;
                    $listacuentacontablefinal[] = $aux;
                }
            }

            if ($cuentacontable['IND_CAB'] === 'D') {
                $currentD = $cuentacontable;
            }

            if (in_array($cuentacontable['IND_CAB'], ['F', 'G', 'H'], true)) {
                $aux = array("INDICADOR" => "0.0000000000000000",
                    "IND_CAB" => "D",
                    "TITULO" => "");
                foreach ($listaperiodos as $periodoaux) {
                    $aux[$periodoaux->COD_PERIODO] = "0";
                }
                $listacuentacontablefinal[] = $aux;
            }

            $listacuentacontablefinal[] = $cuentacontable;

            if (in_array($cuentacontable['IND_CAB'], ['F', 'G', 'H'], true)) {
                $aux = array("INDICADOR" => "0.0000000000000000",
                    "IND_CAB" => "D",
                    "TITULO" => "");
                foreach ($listaperiodos as $periodoaux) {
                    $aux[$periodoaux->COD_PERIODO] = "0";
                }
                $listacuentacontablefinal[] = $aux;
            }

            if (in_array($cuentacontable['IND_CAB'], ['B', 'C', 'D', 'F', 'G', 'H'], true)) {
                if ($cuentacontable['INDICADOR'] >= 1.0 and $cuentacontable['INDICADOR'] < 2.0) {
                    $activosaux[] = $cuentacontable;
                } else {
                    $pasivosaux[] = $cuentacontable;
                }
            }
        }

        if (count($activosaux) > count($pasivosaux)) {
            $activos = $activosaux;
            foreach ($pasivosaux as $pasivoaux) {
                if ($pasivoaux['INDICADOR'] >= 3.0 and $pasivoaux['IND_CAB'] === "B") {
                    for ($i = 0; $i < count($activosaux) - count($pasivosaux); $i++) {
                        $aux = array("INDICADOR" => "0.0000000000000000",
                            "IND_CAB" => "",
                            "TITULO" => "");
                        foreach ($listaperiodos as $periodoaux) {
                            $aux[$periodoaux->COD_PERIODO] = "0";
                        }
                        $pasivos[] = $aux;
                    }
                    $pasivos[] = $pasivoaux;
                } else {
                    $pasivos[] = $pasivoaux;
                }
            }
        } else {
            $pasivos = $pasivosaux;
            foreach ($activosaux as $activoaux) {
                if ($activoaux['INDICADOR'] >= 1.2 and $activoaux['IND_CAB'] === "C") {
                    for ($i = 0; $i < count($pasivosaux) - count($activosaux); $i++) {
                        $aux = array("INDICADOR" => "0.0000000000000000",
                            "IND_CAB" => "",
                            "TITULO" => "");
                        foreach ($listaperiodos as $periodoaux) {
                            $aux[$periodoaux->COD_PERIODO] = "0";
                        }
                        $activos[] = $aux;
                    }
                    $activos[] = $activoaux;
                } else {
                    $activos[] = $activoaux;
                }
            }
        }

        $nombre = 'SITUACION_FINANCIERA(' . Session::get('empresas_meta')->NOM_EMPR . ')';

        Excel::create($nombre, function ($excel) use ($textoempresa, $textoalal, $listaperiodos, $activos, $pasivos, $letras, $listacuentacontablefinal, $textoacumulado, $listaestado, $listaestadodetalle) {
            $excel->sheet('SF', function ($sheet) use ($textoempresa, $textoalal, $listaperiodos, $activos, $pasivos, $letras) {
                $sheet->loadView('reporte/excel/contenedorsituacionfinancieraaux')->with('titulo', $textoempresa)
                    ->with('subtitulo', $textoalal)->with('periodos', $listaperiodos)->with('activos', $activos)->with('pasivos', $pasivos);

                $sheet->setStyle([
                    'font' => [
                        'name' => 'Cambria',   // tu fuente
                        'size' => 10,          // tamaño
                    ]
                ]);

                $letramerge = $letras[(count($listaperiodos) * 2) + 2];

                $sheet->mergeCells('A1:' . $letramerge . '1');
                $sheet->mergeCells('A2:' . $letramerge . '2');
                $sheet->mergeCells('A3:' . $letramerge . '3');
                $sheet->mergeCells('A4:' . $letramerge . '4');

                $sheet->cell('A1:A4', function ($cell) {
                    $cell->setFont([
                        'bold' => true,
                        'italic' => true
                    ]);
                    $cell->setAlignment('center');
                });

                $letranumerica01 = $letras[1] . ':' . $letras[count($listaperiodos)];
                $letranumerica02 = $letras[count($listaperiodos) + 3] . ':' . $letras[(count($listaperiodos) * 2) + 2];

                $sheet->setColumnFormat([
                    $letranumerica01 => '#,##0.00',
                    $letranumerica02 => '#,##0.00',
                ]);

                $letratitulos = 'A';
                $letratitulos01 = $letras[count($listaperiodos) + 2];

                foreach ($activos as $index => $activo) {
                    if ($activo["IND_CAB"] === "G" or $activo["IND_CAB"] === "H" or $activo["IND_CAB"] === "C") {
                        $sheet->cell($letratitulos . ($index + 6), function ($cell) {
                            $cell->setBorder('thin', 'none', 'double', 'none'); // top bottom only
                            $cell->setFont([
                                'bold' => true
                            ]);
                        });
                        foreach ($listaperiodos as $index01 => $periodoaux) {
                            $sheet->cell($letras[$index01 + 1] . ($index + 6), function ($cell) {
                                $cell->setBorder('thin', 'none', 'double', 'none'); // top bottom only
                                $cell->setFont([
                                    'bold' => true
                                ]);
                            });
                        }
                    }
                    if ($activo["IND_CAB"] === "F") {
                        $sheet->cell($letratitulos . ($index + 6), function ($cell) {
                            $cell->setBorder('double', 'none', 'none', 'none'); // top only
                            $cell->setFont([
                                'bold' => true
                            ]);
                        });
                        foreach ($listaperiodos as $index01 => $periodoaux) {
                            $sheet->cell($letras[$index01 + 1] . ($index + 6), function ($cell) {
                                $cell->setBorder('double', 'none', 'none', 'none'); // top bottom only
                                $cell->setFont([
                                    'bold' => true
                                ]);
                            });
                        }
                    }
                    if ($activo["IND_CAB"] === "B") {
                        $sheet->cell($letratitulos . ($index + 6), function ($cell) {
                            $cell->setBorder('none', 'none', 'thin', 'none'); // bottom only
                            $cell->setFont([
                                'bold' => true
                            ]);
                        });
                        foreach ($listaperiodos as $index01 => $periodoaux) {
                            $sheet->cell($letras[$index01 + 1] . ($index + 6), function ($cell) {
                                $cell->setBorder('none', 'none', 'thin', 'none'); // top bottom only
                                $cell->setFont([
                                    'bold' => true
                                ]);
                            });
                        }
                    }
                }

                foreach ($pasivos as $index => $pasivo) {
                    if ($pasivo["IND_CAB"] === "G" or $pasivo["IND_CAB"] === "H" or $pasivo["IND_CAB"] === "C") {
                        $sheet->cell($letratitulos01 . ($index + 6), function ($cell) {
                            $cell->setBorder('thin', 'none', 'double', 'none'); // top bottom only
                            $cell->setFont([
                                'bold' => true
                            ]);
                        });
                        foreach ($listaperiodos as $index01 => $periodoaux) {
                            $sheet->cell($letras[$index01 + 3 + count($listaperiodos)] . ($index + 6), function ($cell) {
                                $cell->setBorder('thin', 'none', 'double', 'none'); // top bottom only
                                $cell->setFont([
                                    'bold' => true
                                ]);
                            });
                        }
                    }
                    if ($pasivo["IND_CAB"] === "F") {
                        $sheet->cell($letratitulos01 . ($index + 6), function ($cell) {
                            $cell->setBorder('double', 'none', 'none', 'none'); // top only
                            $cell->setFont([
                                'bold' => true
                            ]);
                        });
                        foreach ($listaperiodos as $index01 => $periodoaux) {
                            $sheet->cell($letras[$index01 + 3 + count($listaperiodos)] . ($index + 6), function ($cell) {
                                $cell->setBorder('double', 'none', 'none', 'none'); // top bottom only
                                $cell->setFont([
                                    'bold' => true
                                ]);
                            });
                        }
                    }
                    if ($pasivo["IND_CAB"] === "B") {
                        $sheet->cell($letratitulos01 . ($index + 6), function ($cell) {
                            $cell->setBorder('none', 'none', 'thin', 'none'); // bottom only
                            $cell->setFont([
                                'bold' => true
                            ]);
                        });
                        foreach ($listaperiodos as $index01 => $periodoaux) {
                            $sheet->cell($letras[$index01 + 3 + count($listaperiodos)] . ($index + 6), function ($cell) {
                                $cell->setBorder('none', 'none', 'thin', 'none'); // top bottom only
                                $cell->setFont([
                                    'bold' => true
                                ]);
                            });
                        }
                    }
                }
            });

            $excel->sheet('Anexo SF', function ($sheet) use ($textoempresa, $textoalal, $listaperiodos, $letras, $listacuentacontablefinal) {
                $sheet->loadView('reporte/excel/contenedorsituacionfinancieraauxdetalle')->with('titulo', $textoempresa)
                    ->with('subtitulo', $textoalal)->with('periodos', $listaperiodos)->with('listacuentacontable', $listacuentacontablefinal);

                $sheet->setStyle([
                    'font' => [
                        'name' => 'Cambria',   // tu fuente
                        'size' => 9,          // tamaño
                    ]
                ]);

                $letramerge = $letras[count($listaperiodos)];

                $sheet->mergeCells('A1:' . $letramerge . '1');
                $sheet->mergeCells('A2:' . $letramerge . '2');
                $sheet->mergeCells('A3:' . $letramerge . '3');
                $sheet->mergeCells('A4:' . $letramerge . '4');

                $sheet->cell('A1:A4', function ($cell) {
                    $cell->setFont([
                        'bold' => true,
                        'italic' => true
                    ]);
                    $cell->setAlignment('center');
                });

                $letranumerica01 = $letras[1] . ':' . $letras[count($listaperiodos)];

                $sheet->setColumnFormat([
                    $letranumerica01 => '#,##0.00',
                ]);

                foreach ($listaperiodos as $index01 => $periodoaux) {
                    $sheet->cell($letras[$index01 + 1] . '6', function ($cell) {
                        $cell->setBorder('none', 'none', 'thin', 'none'); // top bottom only
                        $cell->setFont([
                            'bold' => true
                        ]);
                    });
                }

                $letratitulos01 = "A";

                foreach ($listacuentacontablefinal as $index => $pasivo) {
                    if (in_array($pasivo['IND_CAB'], ['B', 'C', 'D', 'F', 'G', 'H'], true)) {
                        $sheet->cell($letratitulos01 . ($index + 6), function ($cell) {
                            $cell->setFont([
                                'bold' => true
                            ]);
                        });
                    }
                    if (in_array($pasivo['IND_CAB'], ['F', 'G', 'H'], true)) {
                        foreach ($listaperiodos as $index01 => $periodoaux) {
                            $sheet->cell($letras[$index01 + 1] . ($index + 6), function ($cell) {
                                $cell->setBorder('thin', 'none', 'double', 'none'); // top bottom only
                                $cell->setFont([
                                    'bold' => true
                                ]);
                            });
                        }
                    }
                }

            });

        })->export('xlsx');
    }

    public function actionDescargarDetalleCuentaFinancieraExcel(Request $request)
    {
        set_time_limit(0);
        ini_set("memory_limit", -1);

        $anio = $request['anio'];
        $periodo_inicio_id = $request['periodo_inicio_id'];
        $periodo_fin_id = $request['periodo_fin_id'];
        $nro_cuenta = $request['nro_cuenta'];
        $nombre_cuenta = $request['nombre_cuenta'];
        $empresa_id = Session::get('empresas_meta')->COD_EMPR;

        $periodoinicio = CONPeriodo::where('COD_PERIODO', '=', $periodo_inicio_id)->first();
        $periodofin = CONPeriodo::where('COD_PERIODO', '=', $periodo_fin_id)->first();

        $periodo_array = CONPeriodo::where('COD_ANIO', '=', $anio)
            ->where('COD_EMPR', '=', $empresa_id)
            ->where('CON.PERIODO.COD_MES', '>=', $periodoinicio->COD_MES)
            ->where('CON.PERIODO.COD_MES', '<=', $periodofin->COD_MES)
            ->orderBy('COD_PERIODO', 'ASC')
            ->pluck('COD_PERIODO')->toArray();

        $periodos_list = implode(',', $periodo_array);

        // Build subtitle
        $listaperiodos = CONPeriodo::where('COD_ANIO', '=', $anio)
            ->where('COD_EMPR', '=', $empresa_id)
            ->where('CON.PERIODO.COD_MES', '>=', $periodoinicio->COD_MES)
            ->where('CON.PERIODO.COD_MES', '<=', $periodofin->COD_MES)
            ->orderBy('COD_PERIODO', 'ASC')
            ->get();

        $textoalal = "";
        $ultimo = count($listaperiodos) - 1;
        foreach ($listaperiodos as $index => $periodoaux) {
            $fecha = $periodoaux->FEC_INICIO;
            $texto = \Carbon\Carbon::parse($fecha)->formatLocalized('%d de %B del %Y');
            $fecha2 = $periodoaux->FEC_FIN;
            $texto2 = \Carbon\Carbon::parse($fecha2)->formatLocalized('%d de %B del %Y');
            if (0 === $index) { $textoalal = $textoalal . "Del " . $texto; }
            if ($index === $ultimo) { $textoalal = $textoalal . " Al " . $texto2; }
        }

        $textoempresa = Session::get('empresas_meta')->NOM_EMPR;

        // Call the detail stored procedure
        $listadatos = \DB::select('EXEC sp_GetMovimientosCuentas_det 
            @empresa_id = ?, 
            @anio = ?, 
            @periodos_list = ?,
            @nro_cuenta = ?',
            [
                $empresa_id,
                (int)$anio,
                $periodos_list,
                $nro_cuenta
            ]
        );

        $nombre = 'DETALLE_CUENTA_' . $nro_cuenta . '(' . $textoempresa . ')';

        return Excel::create($nombre, function ($excel) use ($textoempresa, $textoalal, $listadatos, $nombre_cuenta) {
            $excel->sheet('Detalle', function ($sheet) use ($textoempresa, $textoalal, $listadatos, $nombre_cuenta) {
                $sheet->loadView('reporte/excel/situacionfinancieranuevodetallecuenta_excel')
                    ->with('titulo', $textoempresa)
                    ->with('subtitulo', $textoalal)
                    ->with('nombre_cuenta', $nombre_cuenta)
                    ->with('listadatos', $listadatos);

                $sheet->setStyle([
                    'font' => [
                        'name' => 'Inter',
                        'size' => 10,
                    ]
                ]);
            });
        })->export('xlsx');
    }

    public function actionAjaxCompararSituacionFinancieraOperativo(Request $request)
    {

        set_time_limit(0);
        ini_set("memory_limit", -1);
        ini_set('max_execution_time', 0);

        $anio = $request['anio'];
        $periodo_inicio_id = $request['periodo_inicio_id'];
        $periodo_fin_id = $request['periodo_fin_id'];
        $idopcion = $request['idopcion'];
        $reporte = $request['reporte'];

        $periodoinicio = CONPeriodo::where('COD_PERIODO', '=', $periodo_inicio_id)->first();
        $periodofin = CONPeriodo::where('COD_PERIODO', '=', $periodo_fin_id)->first();

        $periodo_array = CONPeriodo::where('COD_ANIO', '=', $anio)
            ->where('COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
            ->where('CON.PERIODO.COD_MES', '>=', $periodoinicio->COD_MES)
            ->where('CON.PERIODO.COD_MES', '<=', $periodofin->COD_MES)
            ->orderBy('COD_PERIODO', 'ASC')
            ->pluck('COD_PERIODO')->toArray();

        $listaperiodos = CONPeriodo::where('COD_ANIO', '=', $anio)
            ->where('COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
            ->where('CON.PERIODO.COD_MES', '>=', $periodoinicio->COD_MES)
            ->where('CON.PERIODO.COD_MES', '<=', $periodofin->COD_MES)
            ->orderBy('COD_PERIODO', 'ASC')
            ->get();

        $periodos = "";
        $contador = 0;

        foreach ($periodo_array as $periodo) {
            if ($contador == 0) {
                $periodos = $periodos . "'" . $periodo . "'";
            } else {
                $periodos = $periodos . ",'" . $periodo . "'";
            }
            $contador++;
        }

        $funcion = $this;

        $this->validate($request, [
            'select_file' => 'required|file|mimes:xls,xlsx'
        ]);

        if ($request->hasFile('select_file')) {
            $file = $request->file('select_file');

            // Procesa el archivo
            $filename = $file->getClientOriginalName();
            //$file->storeAs('storage/imports', $filename);


            $array_excel = array();

            /*
            Excel::load($file, function($reader) use (&$array_excel) {
                $reader->getSheet(0)->getCell('A1')->getValue(); // Leer celda específica

                $sheet = $reader->getSheet(0);

                $highestRow = $sheet->getHighestRow();
                $highestCol = $sheet->getHighestColumn();

                for ($row = 1; $row <= $highestRow; $row++) {
                    for ($col = 'A'; $col <= $highestCol; $col++) {
                        $value = $sheet->getCell($col . $row)->getValue();
                        $array_aux = array("columna"=>$col, "fila"=>$row, "valor"=>$value);
                        array_push($array_excel, $array_aux);
                        //\Log::info("Celda $col$row: $value");
                    }
                }
            });

            dd($array_excel);

            */

            /*
            Excel::load($file, function($reader) use (&$array_excel) {
                $sheet = $reader->getSheet(0);

                $highestRow = $sheet->getHighestRow();                         // Número de filas
                $highestCol = $sheet->getHighestColumn();                      // Última columna (ej. "AA")
                $highestColIndex = PHPExcel_Cell::columnIndexFromString($highestCol); // índice numérico

                for ($row = 1; $row <= $highestRow; $row++) {
                    $fila_data = [];

                    for ($col = 0; $col < $highestColIndex; $col++) {
                        $cell = $sheet->getCellByColumnAndRow($col, $row);
                        $value = $cell->getValue();

                        $colLetter = PHPExcel_Cell::stringFromColumnIndex($col); // A, B, C...
                        $cellRef = $colLetter . $row;

                        $fila_data[$cellRef] = $value;
                    }

                    $array_excel[] = $fila_data; // Agrega la fila al array principal
                }
            });
            */

            Excel::load($file, function ($reader) use (&$array_excel) {

                $sheetCount = $reader->getSheetCount();

                for ($i = 0; $i < $sheetCount; $i++) {
                    $sheet = $reader->getSheet($i);
                    $sheetTitle = $sheet->getTitle(); // Nombre de la hoja

                    $highestRow = $sheet->getHighestRow();
                    $highestCol = $sheet->getHighestColumn();
                    $highestColIndex = PHPExcel_Cell::columnIndexFromString($highestCol);

                    $hoja_data = []; // Datos de una sola hoja

                    for ($row = 1; $row <= $highestRow; $row++) {
                        $fila_data = [];

                        for ($col = 0; $col < $highestColIndex; $col++) {
                            $cell = $sheet->getCellByColumnAndRow($col, $row);
                            $value = $cell->getValue();

                            /*
                            if (is_string($value)) {
                                $value = utf8_decode($value); // o usar mb_convert_encoding
                            }

                            $value_utf8 = is_string($value) ? mb_convert_encoding($value, 'UTF-8') : $value;
                            */

                            $colLetter = PHPExcel_Cell::stringFromColumnIndex($col);
                            //$cellRef = $colLetter . $row;

                            array_push($fila_data, array("columna" => $colLetter, "fila" => $row, "valor" => $value));

                            //$fila_data[$cellRef] = $value;
                        }

                        array_push($hoja_data, $fila_data);

                        //$hoja_data[] = $fila_data;
                    }

                    // Guardamos los datos de la hoja en el array principal, con el nombre de la hoja
                    $array_excel[$sheetTitle] = $hoja_data;
                }

            });

            $array_caja = array();

            $array_cuenta_terceros = array();
            $array_cuenta_letra_terceros = array();
            $array_cuenta_relacionadas = array();
            $array_cuenta_otras_relacionadas = array();
            $array_cuenta_otras = array();
            $array_cuenta_anticipos = array();
            $array_nombres_cliente_terceros = array();
            $array_nombres_cliente_relacionados = array();

            $array_cuenta_proveedor_terceros = array();
            $array_cuenta_proveedor_relacionadas = array();
            $array_cuenta_proveedor_otras = array();
            $array_cuenta_proveedor_anticipos = array();
            $array_nombres_proveedor_terceros = array();
            $array_nombres_proveedor_relacionados = array();

            $ind_caja = 0;

            $ind_cuentas_cobrar = 0;
            $ind_cuenta_terceros = 0;
            $ind_cuenta_letra_terceros = 0;
            $ind_cuenta_relacionadas = 0;
            $ind_cuenta_otras_relacionadas = 0;
            $ind_cuenta_otras = 0;
            $ind_cuenta_anticipos = 0;
            $ind_existencias = 0;

            $ind_cuenta_pagar_terceros = 0;
            $ind_cuenta_pagar_relacionada = 0;
            $ind_cuenta_pagar_otras = 0;
            $ind_remuneraciones = 0;
            $ind_anticipo = 0;
            $ind_costo = 0;

            foreach ($array_excel as $key => $value) {
                foreach ($value as $key2 => $value2) {
                    $nombre_cliente = "";
                    $monto_cliente = "0.00";
                    $nombre_cliente_letra = "";
                    $monto_cliente_letra = "0.00";
                    $nombre_cliente_relacionadas = "";
                    $monto_cliente_relacionadas = "0.00";
                    $nombre_cliente_relacionadas_otras = "";
                    $monto_cliente_relacionadas_otras = "0.00";
                    $nombre_cliente_otras_cuentas = "";
                    $monto_cliente_otras_cuentas = "0.00";
                    $nombre_cliente_anticipos = "";
                    $monto_cliente_anticipos = "0.00";

                    $nombre_proveedor = "";
                    $monto_proveedor = "0.00";
                    $nombre_proveedor_rel = "";
                    $monto_proveedor_rel = "0.00";
                    $nombre_proveedor_otros = "";
                    $monto_proveedor_otros = "0.00";
                    $nombre_proveedor_anticipos = "";
                    $monto_proveedor_anticipos = "0.00";

                    $nombre_caja = "";
                    $monto_caja = "0.00";

                    foreach ($value2 as $key3 => $value3) {
                        $fila_data = $value3["fila"];
                        $columna_data = $value3["columna"];
                        if ($columna_data == 'A') {
                            $value_data = is_null($value3["valor"]) ? "" : trim($value3["valor"]);
                        } else {
                            $value_data = is_null($value3["valor"]) ? "" : mb_strtoupper(trim($value3["valor"]), 'UTF-8');
                        }

                        if ($columna_data == 'A' && $value_data == 'EFECTIVO Y EQUIVALENTE DE EFECTIVO') {
                            $ind_caja = $fila_data;
                        }
                        if ($columna_data == 'A' && $value_data == 'CUENTAS POR COBRAR COMERCIALES (NETO)') {
                            $ind_cuentas_cobrar = $fila_data;
                        }
                        if ($columna_data == 'A' && $value_data == 'ARROZ , SUBPRODUCTOS' && $ind_cuentas_cobrar > 0) {
                            $ind_cuenta_terceros = $fila_data;
                        }
                        if ($columna_data == 'A' && $value_data == 'LETRAS' && $ind_cuentas_cobrar > 0) {
                            $ind_cuenta_letra_terceros = $fila_data;
                        }
                        if ($columna_data == 'A' && $value_data == 'CUENTAS POR COBRAR PARTES RELACIONADAS') {
                            $ind_cuenta_relacionadas = $fila_data;
                        }
                        if ($columna_data == 'A' && $value_data == 'OTRAS CUENTAS POR COBRAR PARTES RELACIONADAS') {
                            $ind_cuenta_otras_relacionadas = $fila_data;
                        }
                        if ($columna_data == 'A' && $value_data == 'OTRAS CUENTAS POR COBRAR') {
                            $ind_cuenta_otras = $fila_data;
                        }
                        if ($columna_data == 'A' && $value_data == 'Anticipos a proveedores') {
                            $ind_cuenta_anticipos = $fila_data;
                        }
                        if ($columna_data == 'A' && $value_data == 'EXISTENCIAS') {
                            $ind_existencias = $fila_data;
                        }
                        if ($columna_data == 'A' && $value_data == 'CUENTAS POR PAGAR COMERCIALES') {
                            $ind_cuenta_pagar_terceros = $fila_data;
                        }
                        if ($columna_data == 'A' && $value_data == 'CUENTAS POR PAGAR PARTES RELACIONADAS.') {
                            $ind_cuenta_pagar_relacionada = $fila_data;
                        }
                        if ($columna_data == 'A' && $value_data == 'OTRAS CUENTAS POR PAGAR PARTES RELACIONADAS.') {
                            $ind_cuenta_pagar_otras = $fila_data;
                        }
                        if ($columna_data == 'A' && $value_data == 'REMUNERACIONES Y PARTICIPACIONES POR PAGAR') {
                            $ind_remuneraciones = $fila_data;
                        }
                        if ($columna_data == 'A' && $value_data == 'ANTICIPOS CLIENTES') {
                            $ind_anticipo = $fila_data;
                        }
                        if ($columna_data == 'A' && $value_data == 'COSTO FINANCIERO') {
                            $ind_costo = $fila_data;
                        }

                        if ($ind_caja > 0 && $fila_data > $ind_caja && $ind_cuentas_cobrar == 0 && $columna_data == 'B') {
                            if ($value_data != "") {
                                $nombre_caja = $value_data;
                            }
                        }

                        if ($ind_caja > 0 && $fila_data > $ind_caja && $ind_cuentas_cobrar == 0 && $columna_data == 'C' && $nombre_caja != "") {
                            if ($value_data != "") {
                                $monto_caja = $value_data;
                            }
                        }

                        if ($ind_cuenta_terceros > 0 && $fila_data > $ind_cuenta_terceros && $ind_cuenta_letra_terceros == 0 && $columna_data == 'B') {
                            if ($value_data != "") {
                                $nombre_cliente = $value_data;
                            }
                        }

                        if ($ind_cuenta_terceros > 0 && $fila_data > $ind_cuenta_terceros && $ind_cuenta_letra_terceros == 0 && $columna_data == 'C' && $nombre_cliente != "") {
                            if ($value_data != "") {
                                $monto_cliente = $value_data;
                            }
                        }

                        if ($ind_cuenta_letra_terceros > 0 && $fila_data > $ind_cuenta_letra_terceros && $ind_cuenta_relacionadas == 0 && $columna_data == 'B') {
                            if ($value_data != "" && !str_contains($value_data, 'TOTAL')) {
                                $nombre_cliente_letra = $value_data;
                            }
                        }

                        if ($ind_cuenta_letra_terceros > 0 && $fila_data > $ind_cuenta_letra_terceros && $ind_cuenta_relacionadas == 0 && $columna_data == 'C' && $nombre_cliente_letra != "") {
                            if ($value_data != "") {
                                $monto_cliente_letra = $value_data;
                            }
                        }

                        if ($ind_cuenta_relacionadas > 0 && $fila_data > $ind_cuenta_relacionadas && $ind_cuenta_otras_relacionadas == 0 && $columna_data == 'B') {
                            if ($value_data != "" && !str_contains($value_data, 'TOTAL')) {
                                $nombre_cliente_relacionadas = $value_data;
                            }
                        }

                        if ($ind_cuenta_relacionadas > 0 && $fila_data > $ind_cuenta_relacionadas && $ind_cuenta_otras_relacionadas == 0 && $columna_data == 'C' && $nombre_cliente_relacionadas != "") {
                            if ($value_data != "") {
                                $monto_cliente_relacionadas = $value_data;
                            }
                        }

                        if ($ind_cuenta_otras_relacionadas > 0 && $fila_data > $ind_cuenta_otras_relacionadas && $ind_cuenta_otras == 0 && $columna_data == 'B') {
                            if ($value_data != "" && !str_contains($value_data, 'TOTAL')) {
                                $nombre_cliente_relacionadas_otras = $value_data;
                            }
                        }

                        if ($ind_cuenta_otras_relacionadas > 0 && $fila_data > $ind_cuenta_otras_relacionadas && $ind_cuenta_otras == 0 && $columna_data == 'C' && $nombre_cliente_relacionadas_otras != "") {
                            if ($value_data != "") {
                                $monto_cliente_relacionadas_otras = $value_data;
                            }
                        }

                        if ($ind_cuenta_otras > 0 && $fila_data > $ind_cuenta_otras && $ind_cuenta_anticipos == 0 && $columna_data == 'B') {
                            if ($value_data != "" && !str_contains($value_data, 'TOTAL')) {
                                $nombre_cliente_otras_cuentas = $value_data;
                            }
                        }

                        if ($ind_cuenta_otras > 0 && $fila_data > $ind_cuenta_otras && $ind_cuenta_anticipos == 0 && $columna_data == 'C' && $nombre_cliente_otras_cuentas != "") {
                            if ($value_data != "") {
                                $monto_cliente_otras_cuentas = $value_data;
                            }
                        }

                        if ($ind_cuenta_anticipos > 0 && $fila_data > $ind_cuenta_anticipos && $ind_existencias == 0 && $columna_data == 'B') {
                            if ($value_data != "" && !str_contains($value_data, 'TOTAL')) {
                                $nombre_cliente_anticipos = $value_data;
                            }
                        }

                        if ($ind_cuenta_anticipos > 0 && $fila_data > $ind_cuenta_anticipos && $ind_existencias == 0 && $columna_data == 'C' && $nombre_cliente_anticipos != "") {
                            if ($value_data != "") {
                                $monto_cliente_anticipos = $value_data;
                            }
                        }

                        if ($ind_cuenta_pagar_terceros > 0 && $fila_data > $ind_cuenta_pagar_terceros && $ind_cuenta_pagar_relacionada == 0 && $columna_data == 'B') {
                            if ($value_data != "" && !str_contains($value_data, 'TOTAL')) {
                                $nombre_proveedor = $value_data;
                            }
                        }

                        if ($ind_cuenta_pagar_terceros > 0 && $fila_data > $ind_cuenta_pagar_terceros && $ind_cuenta_pagar_relacionada == 0 && $columna_data == 'C' && $nombre_proveedor != "") {
                            if ($value_data != "") {
                                $monto_proveedor = $value_data;
                            }
                        }

                        if ($ind_cuenta_pagar_relacionada > 0 && $fila_data > $ind_cuenta_pagar_relacionada && $ind_cuenta_pagar_otras == 0 && $columna_data == 'B') {
                            if ($value_data != "" && !str_contains($value_data, 'TOTAL')) {
                                $nombre_proveedor_rel = $value_data;
                            }
                        }

                        if ($ind_cuenta_pagar_relacionada > 0 && $fila_data > $ind_cuenta_pagar_relacionada && $ind_cuenta_pagar_otras == 0 && $columna_data == 'C' && $nombre_proveedor_rel != "") {
                            if ($value_data != "") {
                                $monto_proveedor_rel = $value_data;
                            }
                        }

                        if ($ind_cuenta_pagar_otras > 0 && $fila_data > $ind_cuenta_pagar_otras && $ind_remuneraciones == 0 && $columna_data == 'B') {
                            if ($value_data != "" && !str_contains($value_data, 'TOTAL')) {
                                $nombre_proveedor_otros = $value_data;
                            }
                        }

                        if ($ind_cuenta_pagar_otras > 0 && $fila_data > $ind_cuenta_pagar_otras && $ind_remuneraciones == 0 && $columna_data == 'C' && $nombre_proveedor_otros != "") {
                            if ($value_data != "") {
                                $monto_proveedor_otros = $value_data;
                            }
                        }

                        if ($ind_anticipo > 0 && $fila_data > $ind_anticipo && $ind_costo == 0 && $columna_data == 'B') {
                            if ($value_data != "" && !str_contains($value_data, 'TOTAL')) {
                                $nombre_proveedor_anticipos = $value_data;
                            }
                        }

                        if ($ind_anticipo > 0 && $fila_data > $ind_anticipo && $ind_costo == 0 && $columna_data == 'C' && $nombre_proveedor_anticipos != "") {
                            if ($value_data != "") {
                                $monto_proveedor_anticipos = $value_data;
                            }
                        }

                    }
                    if ($nombre_caja != "" && $monto_caja != "") {
                        $array_caja[] = array("nombre_caja" => $nombre_caja, "monto_caja" => $monto_caja);
                    }
                    if ($nombre_cliente != "" && $monto_cliente != "") {
                        $array_cuenta_terceros[] = array("nombre_cliente" => $nombre_cliente, "monto_cliente" => $monto_cliente);
                        array_push($array_nombres_cliente_terceros, $nombre_cliente);
                    }
                    if ($nombre_cliente_letra != "" && $monto_cliente_letra != "") {
                        $array_cuenta_letra_terceros[] = array("nombre_cliente" => $nombre_cliente_letra, "monto_cliente" => $monto_cliente_letra);
                        array_push($array_nombres_cliente_terceros, $nombre_cliente_letra);
                    }
                    if ($nombre_cliente_relacionadas != "" && $monto_cliente_relacionadas != "") {
                        $array_cuenta_relacionadas[] = array("nombre_cliente" => $nombre_cliente_relacionadas, "monto_cliente" => $monto_cliente_relacionadas);
                        array_push($array_nombres_cliente_relacionados, $nombre_cliente_relacionadas);
                    }
                    if ($nombre_cliente_relacionadas_otras != "" && $monto_cliente_relacionadas_otras != "") {
                        $array_cuenta_otras_relacionadas[] = array("nombre_cliente" => $nombre_cliente_relacionadas_otras, "monto_cliente" => $monto_cliente_relacionadas_otras);
                        array_push($array_nombres_cliente_relacionados, $nombre_cliente_relacionadas_otras);
                    }
                    if ($nombre_cliente_otras_cuentas != "" && $monto_cliente_otras_cuentas != "") {
                        $array_cuenta_otras[] = array("nombre_cliente" => $nombre_cliente_otras_cuentas, "monto_cliente" => $monto_cliente_otras_cuentas);
                        array_push($array_nombres_cliente_terceros, $nombre_cliente_otras_cuentas);
                    }
                    if ($nombre_cliente_anticipos != "" && $monto_cliente_anticipos != "") {
                        $array_cuenta_anticipos[] = array("nombre_cliente" => $nombre_cliente_anticipos, "monto_cliente" => $monto_cliente_anticipos);
                        array_push($array_nombres_cliente_terceros, $nombre_cliente_anticipos);
                    }
                    if ($nombre_proveedor != "" && $monto_proveedor != "") {
                        $array_cuenta_proveedor_terceros[] = array("nombre_cliente" => $nombre_proveedor, "monto_cliente" => $monto_proveedor);
                        array_push($array_nombres_proveedor_terceros, $nombre_proveedor);
                    }
                    if ($nombre_proveedor_rel != "" && $monto_proveedor_rel != "") {
                        $array_cuenta_proveedor_relacionadas[] = array("nombre_cliente" => $nombre_proveedor_rel, "monto_cliente" => $monto_proveedor_rel);
                        array_push($array_nombres_proveedor_relacionados, $nombre_proveedor_rel);
                    }
                    if ($nombre_proveedor_otros != "" && $monto_proveedor_otros != "") {
                        $array_cuenta_proveedor_otras[] = array("nombre_cliente" => $nombre_proveedor_otros, "monto_cliente" => $monto_proveedor_otros);
                        array_push($array_nombres_proveedor_relacionados, $nombre_proveedor_otros);
                    }
                    if ($nombre_proveedor_anticipos != "" && $monto_proveedor_anticipos != "") {
                        $array_cuenta_proveedor_anticipos[] = array("nombre_cliente" => $nombre_proveedor_anticipos, "monto_cliente" => $monto_proveedor_anticipos);
                        array_push($array_nombres_proveedor_terceros, $nombre_proveedor_anticipos);
                    }
                }
            }

            if ($reporte == 'DETALLADO') {

                $listacuentacontable = $this->generar_estado_situacion_financiera_operativo(Session::get('empresas_meta')->COD_EMPR, $periodos, 'D');

            } else {

                $listacuentacontable = $this->generar_estado_situacion_financiera_operativo(Session::get('empresas_meta')->COD_EMPR, $periodos, '');

            }

            $arraySinDuplicadosT = array_unique($array_nombres_cliente_terceros);
            $arraySinDuplicadosR = array_unique($array_nombres_cliente_relacionados);
            $arraySinDuplicadosTP = array_unique($array_nombres_proveedor_terceros);
            $arraySinDuplicadosRP = array_unique($array_nombres_proveedor_relacionados);

            $array_final_clientes_terceros = array();
            $array_final_clientes_relacionados = array();
            $array_final_proveedores_terceros = array();
            $array_final_proveedores_relacionados = array();
            $array_final_solo_osiris_terceros = array();
            $array_final_solo_osiris_relacionados = array();
            $array_final_solo_osiris_terceros_p = array();
            $array_final_solo_osiris_relacionados_p = array();
            $array_final_caja = array();
            $array_final_caja_osiris = array();

            foreach ($array_caja as $key => $value) {
                $nombre_caja_pr = $value["nombre_caja"];
                $monto_caja_pr = $value["monto_caja"];
                $monto_caja_osiris_pr = "0.00";
                foreach ($listacuentacontable as $key2 => $value2) {
                    $nombre_caja = $value2["TITULO"];
                    $indicador = $value2["INDICADOR"];
                    $monto_caja = $value2[$periodo_inicio_id];
                    if ($nombre_caja_pr == $nombre_caja && ($indicador == '1.101000' || $indicador == '1.101010')) {
                        $monto_caja_osiris_pr = $monto_caja;
                        break;
                    }
                }
                array_push($array_final_caja, array("nombre_caja" => $nombre_caja_pr,
                    "monto_caja" => $monto_caja_pr, "monto_osiris" => $monto_caja_osiris_pr));
            }

            foreach ($listacuentacontable as $key6 => $value6) {
                $nombre_cuenta = $value6["TITULO"];
                $indicador = $value6["INDICADOR"];
                $monto_cuenta = $value6[$periodo_inicio_id];
                $encontrado = false;
                if ($indicador == '1.101000' || $indicador == '1.101010') {
                    foreach ($array_caja as $key11 => $value11) {
                        if ($nombre_cuenta == $value11) {
                            $encontrado = true;
                        }
                    }
                    if (!$encontrado) {
                        array_push($array_final_caja_osiris, array("nombre_cuenta" => $nombre_cuenta, "monto_cuenta" => $monto_cuenta));
                    }
                }
                if ($indicador == '1.101212') {
                    foreach ($arraySinDuplicadosT as $key7 => $value7) {
                        if ($nombre_cuenta == $value7) {
                            $encontrado = true;
                        }
                    }
                    if (!$encontrado) {
                        array_push($array_final_solo_osiris_terceros, array("nombre_cuenta" => $nombre_cuenta, "monto_cuenta" => $monto_cuenta));
                    }
                }
                if ($indicador == '1.101313') {
                    foreach ($arraySinDuplicadosR as $key8 => $value8) {
                        if ($nombre_cuenta == $value8) {
                            $encontrado = true;
                        }
                    }
                    if (!$encontrado) {
                        array_push($array_final_solo_osiris_relacionados, array("nombre_cuenta" => $nombre_cuenta, "monto_cuenta" => $monto_cuenta));
                    }
                }
                if ($indicador == '2.104242') {
                    foreach ($arraySinDuplicadosTP as $key9 => $value9) {
                        if ($nombre_cuenta == $value9) {
                            $encontrado = true;
                        }
                    }
                    if (!$encontrado) {
                        array_push($array_final_solo_osiris_terceros_p, array("nombre_cuenta" => $nombre_cuenta, "monto_cuenta" => $monto_cuenta));
                    }
                }
                if ($indicador == '2.104343') {
                    foreach ($arraySinDuplicadosRP as $key10 => $value10) {
                        if ($nombre_cuenta == $value10) {
                            $encontrado = true;
                        }
                    }
                    if (!$encontrado) {
                        array_push($array_final_solo_osiris_relacionados_p, array("nombre_cuenta" => $nombre_cuenta, "monto_cuenta" => $monto_cuenta));
                    }
                }
            }

            foreach ($arraySinDuplicadosT as $key => $value5) {
                $nombre_cliente_pr = $value5;
                $monto_cliente_pr = "0.00";
                $monto_cliente_letra_pr = "0.00";
                $monto_cliente_anticipo_pr = "0.00";
                $monto_cliente_osiris_pr = "0.00";
                foreach ($array_cuenta_terceros as $key => $value) {
                    $nombre_cliente = $value["nombre_cliente"];
                    $monto_cliente = $value["monto_cliente"];
                    if ($nombre_cliente_pr == $nombre_cliente) {
                        $monto_cliente_pr = $monto_cliente;
                        break;
                    }
                }
                foreach ($array_cuenta_otras as $key4 => $value4) {
                    $nombre_cliente_otros = $value4["nombre_cliente"];
                    $monto_cliente_otros = $value4["monto_cliente"];
                    if ($nombre_cliente_pr == $nombre_cliente_otros) {
                        $monto_cliente_pr = $monto_cliente_otros;
                        break;
                    }
                }
                foreach ($array_cuenta_letra_terceros as $key2 => $value2) {
                    $nombre_letra = $value2["nombre_cliente"];
                    $monto_letra = $value2["monto_cliente"];
                    if ($nombre_cliente_pr == $nombre_letra) {
                        $monto_cliente_letra_pr = $monto_letra;
                        break;
                    }
                }
                foreach ($array_cuenta_anticipos as $key3 => $value3) {
                    $nombre_anticipos = $value3["nombre_cliente"];
                    $monto_anticipos = $value3["monto_cliente"];
                    if ($nombre_cliente_pr == $nombre_anticipos) {
                        $monto_cliente_anticipo_pr = $monto_anticipos;
                        break;
                    }
                }
                foreach ($listacuentacontable as $key6 => $value6) {
                    $nombre_cuenta = $value6["TITULO"];
                    $indicador = $value6["INDICADOR"];
                    $monto_cuenta = $value6[$periodo_inicio_id];
                    if ($nombre_cliente_pr == $nombre_cuenta && ($indicador == '1.101212' || $indicador == '1.101313')) {
                        $monto_cliente_osiris_pr = $monto_cuenta;
                        break;
                    }
                }
                array_push($array_final_clientes_terceros, array("nombre_cliente" => $nombre_cliente_pr,
                    "monto_cliente" => $monto_cliente_pr, "monto_letra_cliente" => $monto_cliente_letra_pr,
                    "monto_anticipos_cliente" => $monto_cliente_anticipo_pr, "monto_osiris" => $monto_cliente_osiris_pr));
            }

            foreach ($arraySinDuplicadosR as $key => $value5) {
                $nombre_cliente_pr = $value5;
                $monto_cliente_pr = "0.00";
                $monto_cliente_letra_pr = "0.00";
                $monto_cliente_anticipo_pr = "0.00";
                $monto_cliente_osiris_pr = "0.00";
                foreach ($array_cuenta_relacionadas as $key => $value) {
                    $nombre_cliente = $value["nombre_cliente"];
                    $monto_cliente = $value["monto_cliente"];
                    if ($nombre_cliente_pr == $nombre_cliente) {
                        $monto_cliente_pr = $monto_cliente;
                        break;
                    }
                }
                foreach ($array_cuenta_otras_relacionadas as $key4 => $value4) {
                    $nombre_cliente_otros = $value4["nombre_cliente"];
                    $monto_cliente_otros = $value4["monto_cliente"];
                    if ($nombre_cliente_pr == $nombre_cliente_otros) {
                        $monto_cliente_pr = $monto_cliente_otros;
                        break;
                    }
                }
                foreach ($array_cuenta_anticipos as $key3 => $value3) {
                    $nombre_anticipos = $value3["nombre_cliente"];
                    $monto_anticipos = $value3["monto_cliente"];
                    if ($nombre_cliente_pr == $nombre_anticipos) {
                        $monto_cliente_anticipo_pr = $monto_anticipos;
                        break;
                    }
                }
                foreach ($listacuentacontable as $key6 => $value6) {
                    $nombre_cuenta = $value6["TITULO"];
                    $indicador = $value6["INDICADOR"];
                    $monto_cuenta = $value6[$periodo_inicio_id];
                    if ($nombre_cliente_pr == $nombre_cuenta && ($indicador == '1.101212' || $indicador == '1.101313')) {
                        $monto_cliente_osiris_pr = $monto_cuenta;
                        break;
                    }
                }
                array_push($array_final_clientes_relacionados, array("nombre_cliente" => $nombre_cliente_pr,
                    "monto_cliente" => $monto_cliente_pr, "monto_letra_cliente" => $monto_cliente_letra_pr,
                    "monto_anticipos_cliente" => $monto_cliente_anticipo_pr, "monto_osiris" => $monto_cliente_osiris_pr));
            }

            foreach ($arraySinDuplicadosTP as $key => $value5) {
                $nombre_cliente_pr = $value5;
                $monto_cliente_pr = "0.00";
                $monto_cliente_anticipo_pr = "0.00";
                $monto_cliente_osiris_pr = "0.00";
                foreach ($array_cuenta_proveedor_terceros as $key => $value) {
                    $nombre_cliente = $value["nombre_cliente"];
                    $monto_cliente = $value["monto_cliente"];
                    if ($nombre_cliente_pr == $nombre_cliente) {
                        $monto_cliente_pr = $monto_cliente;
                        break;
                    }
                }
                foreach ($array_cuenta_proveedor_anticipos as $key3 => $value3) {
                    $nombre_anticipos = $value3["nombre_cliente"];
                    $monto_anticipos = $value3["monto_cliente"];
                    if ($nombre_cliente_pr == $nombre_anticipos) {
                        $monto_cliente_anticipo_pr = $monto_anticipos;
                        break;
                    }
                }
                foreach ($listacuentacontable as $key6 => $value6) {
                    $nombre_cuenta = $value6["TITULO"];
                    $indicador = $value6["INDICADOR"];
                    $monto_cuenta = $value6[$periodo_inicio_id];
                    if ($nombre_cliente_pr == $nombre_cuenta && ($indicador == '2.104242' || $indicador == '2.104343')) {
                        $monto_cliente_osiris_pr = $monto_cuenta;
                        break;
                    }
                }
                array_push($array_final_proveedores_terceros, array("nombre_cliente" => $nombre_cliente_pr,
                    "monto_cliente" => $monto_cliente_pr, "monto_anticipos_cliente" => $monto_cliente_anticipo_pr,
                    "monto_osiris" => $monto_cliente_osiris_pr));
            }

            foreach ($arraySinDuplicadosRP as $key => $value5) {
                $nombre_cliente_pr = $value5;
                $monto_cliente_pr = "0.00";
                $monto_cliente_anticipo_pr = "0.00";
                $monto_cliente_osiris_pr = "0.00";
                foreach ($array_cuenta_proveedor_relacionadas as $key => $value) {
                    $nombre_cliente = $value["nombre_cliente"];
                    $monto_cliente = $value["monto_cliente"];
                    if ($nombre_cliente_pr == $nombre_cliente) {
                        $monto_cliente_pr = $monto_cliente;
                        break;
                    }
                }
                foreach ($array_cuenta_proveedor_otras as $key4 => $value4) {
                    $nombre_cliente_otros = $value4["nombre_cliente"];
                    $monto_cliente_otros = $value4["monto_cliente"];
                    if ($nombre_cliente_pr == $nombre_cliente_otros) {
                        $monto_cliente_pr = $monto_cliente_otros;
                        break;
                    }
                }
                foreach ($array_cuenta_proveedor_anticipos as $key3 => $value3) {
                    $nombre_anticipos = $value3["nombre_cliente"];
                    $monto_anticipos = $value3["monto_cliente"];
                    if ($nombre_cliente_pr == $nombre_anticipos) {
                        $monto_cliente_anticipo_pr = $monto_anticipos;
                        break;
                    }
                }
                foreach ($listacuentacontable as $key6 => $value6) {
                    $nombre_cuenta = $value6["TITULO"];
                    $indicador = $value6["INDICADOR"];
                    $monto_cuenta = $value6[$periodo_inicio_id];
                    if ($nombre_cliente_pr == $nombre_cuenta && ($indicador == '2.104242' || $indicador == '2.104343')) {
                        $monto_cliente_osiris_pr = $monto_cuenta;
                        break;
                    }
                }
                array_push($array_final_proveedores_relacionados, array("nombre_cliente" => $nombre_cliente_pr,
                    "monto_cliente" => $monto_cliente_pr, "monto_anticipos_cliente" => $monto_cliente_anticipo_pr,
                    "monto_osiris" => $monto_cliente_osiris_pr));
            }

            $funcion = $this;


            $titulo = 'COMPARATIVO_CONTABILIDAD_OSIRIS(' . Session::get('empresas_meta')->NOM_EMPR . ')';

            Excel::create($titulo, function ($excel) use (
                $funcion, $array_final_caja, $array_final_caja_osiris, $array_final_clientes_terceros,
                $array_final_clientes_relacionados, $array_final_proveedores_terceros, $array_final_proveedores_relacionados,
                $array_final_solo_osiris_terceros, $array_final_solo_osiris_relacionados, $array_final_solo_osiris_terceros_p,
                $array_final_solo_osiris_relacionados_p
            ) {
                $excel->sheet('CAJA BANCO CONTA', function ($sheet) use ($array_final_caja, $funcion) {
                    $sheet->setAutoSize(true);
                    $sheet->setStyle(array(
                        'font' => array(
                            'name' => 'Calibri',
                            'size' => 9
                        )
                    ));
                    $sheet->setColumnFormat(array(
                        'B:G' => '#,##0.00'
                    ));
                    $sheet->loadView('reporte/excel/reportecajameta')->with('listaanalisis', $array_final_caja)
                        ->with('funcion', $funcion);
                });
                $excel->sheet('CAJA BANCO OSIRIS', function ($sheet) use ($array_final_caja_osiris, $funcion) {
                    $sheet->setAutoSize(true);
                    $sheet->setStyle(array(
                        'font' => array(
                            'name' => 'Calibri',
                            'size' => 9
                        )
                    ));
                    $sheet->setColumnFormat(array(
                        'B:G' => '#,##0.00'
                    ));
                    $sheet->loadView('reporte/excel/reporteclientesproveedoresosiris')->with('listaanalisis', $array_final_caja_osiris)
                        ->with('funcion', $funcion);
                });
                $excel->sheet('CLI. TER. CONTA.', function ($sheet) use ($array_final_clientes_terceros, $funcion) {
                    $sheet->setAutoSize(true);
                    $sheet->setStyle(array(
                        'font' => array(
                            'name' => 'Calibri',
                            'size' => 9
                        )
                    ));
                    $sheet->setColumnFormat(array(
                        'B:G' => '#,##0.00'
                    ));
                    $sheet->loadView('reporte/excel/reporteclientesmeta')->with('listaanalisis', $array_final_clientes_terceros)
                        ->with('funcion', $funcion);
                });
                $excel->sheet('CLI. REL. CONTA.', function ($sheet) use ($array_final_clientes_relacionados, $funcion) {
                    $sheet->setAutoSize(true);
                    $sheet->setStyle(array(
                        'font' => array(
                            'name' => 'Calibri',
                            'size' => 9
                        )
                    ));
                    $sheet->setColumnFormat(array(
                        'B:G' => '#,##0.00'
                    ));
                    $sheet->loadView('reporte/excel/reporteclientesmeta')->with('listaanalisis', $array_final_clientes_relacionados)
                        ->with('funcion', $funcion);
                });
                $excel->sheet('PROV. TER. CONTA.', function ($sheet) use ($array_final_proveedores_terceros, $funcion) {
                    $sheet->setAutoSize(true);
                    $sheet->setStyle(array(
                        'font' => array(
                            'name' => 'Calibri',
                            'size' => 9
                        )
                    ));
                    $sheet->setColumnFormat(array(
                        'B:G' => '#,##0.00'
                    ));
                    $sheet->loadView('reporte/excel/reporteproveedoresmeta')->with('listaanalisis', $array_final_proveedores_terceros)
                        ->with('funcion', $funcion);
                });
                $excel->sheet('PROV. REL. CONTA.', function ($sheet) use ($array_final_proveedores_relacionados, $funcion) {
                    $sheet->setAutoSize(true);
                    $sheet->setStyle(array(
                        'font' => array(
                            'name' => 'Calibri',
                            'size' => 9
                        )
                    ));
                    $sheet->setColumnFormat(array(
                        'B:G' => '#,##0.00'
                    ));
                    $sheet->loadView('reporte/excel/reporteproveedoresmeta')->with('listaanalisis', $array_final_proveedores_relacionados)
                        ->with('funcion', $funcion);
                });
                $excel->sheet('CLI. TER. OSIRIS', function ($sheet) use ($array_final_solo_osiris_terceros, $funcion) {
                    $sheet->setAutoSize(true);
                    $sheet->setStyle(array(
                        'font' => array(
                            'name' => 'Calibri',
                            'size' => 9
                        )
                    ));
                    $sheet->setColumnFormat(array(
                        'B:G' => '#,##0.00'
                    ));
                    $sheet->loadView('reporte/excel/reporteclientesproveedoresosiris')->with('listaanalisis', $array_final_solo_osiris_terceros)
                        ->with('funcion', $funcion);
                });
                $excel->sheet('CLI. REL. OSIRIS', function ($sheet) use ($array_final_solo_osiris_relacionados, $funcion) {
                    $sheet->setAutoSize(true);
                    $sheet->setStyle(array(
                        'font' => array(
                            'name' => 'Calibri',
                            'size' => 9
                        )
                    ));
                    $sheet->setColumnFormat(array(
                        'B:G' => '#,##0.00'
                    ));
                    $sheet->loadView('reporte/excel/reporteclientesproveedoresosiris')->with('listaanalisis', $array_final_solo_osiris_relacionados)
                        ->with('funcion', $funcion);
                });
                $excel->sheet('PROV. TER. OSIRIS', function ($sheet) use ($array_final_solo_osiris_terceros_p, $funcion) {
                    $sheet->setAutoSize(true);
                    $sheet->setStyle(array(
                        'font' => array(
                            'name' => 'Calibri',
                            'size' => 9
                        )
                    ));
                    $sheet->setColumnFormat(array(
                        'B:G' => '#,##0.00'
                    ));
                    $sheet->loadView('reporte/excel/reporteclientesproveedoresosiris')->with('listaanalisis', $array_final_solo_osiris_terceros_p)
                        ->with('funcion', $funcion);
                });
                $excel->sheet('PROV. REL. OSIRIS', function ($sheet) use ($array_final_solo_osiris_relacionados_p, $funcion) {
                    $sheet->setAutoSize(true);
                    $sheet->setStyle(array(
                        'font' => array(
                            'name' => 'Calibri',
                            'size' => 9
                        )
                    ));
                    $sheet->setColumnFormat(array(
                        'B:G' => '#,##0.00'
                    ));
                    $sheet->loadView('reporte/excel/reporteclientesproveedoresosiris')->with('listaanalisis', $array_final_solo_osiris_relacionados_p)
                        ->with('funcion', $funcion);
                });
            })->export('xlsx');

            // Puedes retornar, guardar o mostrar el array:
            //return response()->json($array_final_solo_osiris_terceros);

            //return response()->json(['ok' => true, 'archivo' => $filename]);
        }

        //return response()->json(['error' => 'Archivo no recibido'], 400);


    }

    public function actionAjaxBuscarSituacionFinancieraOperativo(Request $request)
    {

        set_time_limit(0);
        ini_set("memory_limit", -1);
        ini_set('max_execution_time', 0);

        $anio = $request['anio'];
        $periodo_inicio_id = $request['periodo_inicio_id'];
        $periodo_fin_id = $request['periodo_fin_id'];
        $idopcion = $request['idopcion'];
        $reporte = $request['reporte'];

        $periodoinicio = CONPeriodo::where('COD_PERIODO', '=', $periodo_inicio_id)->first();
        $periodofin = CONPeriodo::where('COD_PERIODO', '=', $periodo_fin_id)->first();

        $periodo_array = CONPeriodo::where('COD_ANIO', '=', $anio)
            ->where('COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
            ->where('CON.PERIODO.COD_MES', '>=', $periodoinicio->COD_MES)
            ->where('CON.PERIODO.COD_MES', '<=', $periodofin->COD_MES)
            ->orderBy('COD_PERIODO', 'ASC')
            ->pluck('COD_PERIODO')->toArray();

        $listaperiodos = CONPeriodo::where('COD_ANIO', '=', $anio)
            ->where('COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
            ->where('CON.PERIODO.COD_MES', '>=', $periodoinicio->COD_MES)
            ->where('CON.PERIODO.COD_MES', '<=', $periodofin->COD_MES)
            ->orderBy('COD_PERIODO', 'ASC')
            ->get();

        $periodos = "";
        $contador = 0;

        foreach ($periodo_array as $periodo) {
            if ($contador == 0) {
                $periodos = $periodos . "'" . $periodo . "'";
            } else {
                $periodos = $periodos . ",'" . $periodo . "'";
            }
            $contador++;
        }

        $funcion = $this;

        if ($reporte == 'DETALLADO') {

            $listacuentacontable = $this->generar_estado_situacion_financiera_operativo(Session::get('empresas_meta')->COD_EMPR, $periodos, 'D');

            return View::make('reporte/ajax/alistasituacionfinancieraaoperativo',
                [
                    'listacuentacontable' => $listacuentacontable,
                    'listaperiodo' => $listaperiodos,
                    'periodo_inicio_id' => $periodo_inicio_id,
                    'periodo_fin_id' => $periodo_fin_id,
                    'idopcion' => $idopcion,
                    'funcion' => $funcion,
                    'ajax' => true,
                ]);

        } else {

            $listacuentacontable = $this->generar_estado_situacion_financiera_operativo(Session::get('empresas_meta')->COD_EMPR, $periodos, '');

            return View::make('reporte/ajax/alistasituacionfinancieraconsolidadoaoperativo',
                [
                    'listacuentacontable' => $listacuentacontable,
                    'listaperiodo' => $listaperiodos,
                    'periodo_inicio_id' => $periodo_inicio_id,
                    'periodo_fin_id' => $periodo_fin_id,
                    'idopcion' => $idopcion,
                    'funcion' => $funcion,
                    'ajax' => true,
                ]);


        }

    }

    public function llenarexcelconsolidado($path, $listaperiodo, $listacuentacontable)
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
            ->setBackgroundColor(Color::rgb(29, 58, 109))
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
            ->setFormat('0.00000000')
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

        $style_cabecera_pr = (new StyleBuilder())
            ->setFontName('Cambria')
            ->setFontBold()
            ->setFontSize(9)
            ->setFontColor(Color::BLACK)
            ->setShouldWrapText(false)
            ->setCellAlignment(CellAlignment::LEFT)
            ->setBorder($border)
            ->setBackgroundColor(Color::rgb(95, 153, 245))
            ->build();

        $style_number_pr = (new StyleBuilder())
            ->setFontName('Cambria')
            ->setFormat('0.00000000')
            ->setFontBold()
            ->setFontSize(9)
            ->setFontColor(Color::BLACK)
            ->setShouldWrapText(false)
            ->setCellAlignment(CellAlignment::RIGHT)
            ->setBorder($border)
            ->setBackgroundColor(Color::rgb(95, 153, 245))
            ->build();

        $style_cabecera_sec = (new StyleBuilder())
            ->setFontName('Cambria')
            ->setFontBold()
            ->setFontSize(9)
            ->setFontColor(Color::BLACK)
            ->setShouldWrapText(false)
            ->setCellAlignment(CellAlignment::LEFT)
            ->setBorder($border)
            ->setBackgroundColor(Color::rgb(173, 216, 230))
            ->build();

        $style_number_sec = (new StyleBuilder())
            ->setFontName('Cambria')
            ->setFormat('0.00000000')
            ->setFontBold()
            ->setFontSize(9)
            ->setFontColor(Color::BLACK)
            ->setShouldWrapText(false)
            ->setCellAlignment(CellAlignment::RIGHT)
            ->setBorder($border)
            ->setBackgroundColor(Color::rgb(173, 216, 230))
            ->build();

        /*
        $style_cabecera_ter = (new StyleBuilder())
            ->setFontColor(Color::BLACK)
            ->setBackgroundColor(Color::rgb(59,196,250))
            ->setCellAlignment(CellAlignment::LEFT)
            ->build();
        */

        $cuenta = 0;
        $nombrecuenta = '';
        $sumatotal = 0.0;
        $encontrado = false;
        $contador = 1;

        $newSheet1 = $writer->getCurrentSheet();
        $newSheet1->setName('SF');
        $letra = "";
        switch (count($listaperiodo)) {
            case 1:
                $letra = "B";
                break;
            case 2:
                $letra = "C";
                break;
            case 3:
                $letra = "D";
                break;
            case 4:
                $letra = "E";
                break;
            case 5:
                $letra = "F";
                break;
            case 6:
                $letra = "G";
                break;
            case 7:
                $letra = "H";
                break;
            case 8:
                $letra = "I";
                break;
            case 9:
                $letra = "J";
                break;
            case 10:
                $letra = "K";
                break;
            case 11:
                $letra = "L";
                break;
            case 12:
                $letra = "M";
                break;
        }
        $mergeRanges = array('A' . $contador . ':' . $letra . $contador); // you can list the cells you want to merge like this ['A1:A4','A1:E1']

        $cells = array(
            WriterEntityFactory::createCell('ESTADO DE SITUACIÓN FINANCIERA')
        );

        /** AGREGAR CABECERA EXCEL */
        $singleRow = WriterEntityFactory::createRow($cells, $style_cabecera);
        $writer->addRow($singleRow);

        $contador = $contador + 1;

        $cells = array(
            WriterEntityFactory::createCell('ACTIVO')
        );

        foreach ($listaperiodo as $periodo) {
            array_push($cells, WriterEntityFactory::createCell($periodo->TXT_NOMBRE . ' / ' . $periodo->COD_ANIO));
        }

        /** AGREGAR CABECERA 2 EXCEL */
        $singleRow = WriterEntityFactory::createRow($cells, $style_cabecera_pr);
        $writer->addRow($singleRow);

        $contador = $contador + 1;

        $cells = array(
            WriterEntityFactory::createCell('ACTIVO CORRIENTE')
        );

        foreach ($listaperiodo as $periodo) {
            array_push($cells, WriterEntityFactory::createCell(''));
        }

        /** AGREGAR CABECERA 3 EXCEL */
        $singleRow = WriterEntityFactory::createRow($cells, $style_cabecera_sec);
        $writer->addRow($singleRow);

        array_push($mergeRanges, 'A' . $contador . ':' . $letra . $contador);
        $contador = $contador + 1;

        foreach ($listacuentacontable as $cuentacontable) {
            if ($cuenta !== $cuentacontable['GRUPO'] and $cuentacontable['tipo_cuenta_balance_id'] === 'MTC0000000000001') {
                $cuenta = $cuentacontable['GRUPO'];
                $nombrecuenta = $cuentacontable['nombre'];
                $cells = array(WriterEntityFactory::createCell($nombrecuenta, $style_general));
                foreach ($listaperiodo as $periodo) {
                    $encontrado = false;
                    foreach ($listacuentacontable as $cuentacontableactivo) {
                        if ($cuenta === $cuentacontableactivo['GRUPO'] and $cuentacontableactivo['tipo_cuenta_balance_id'] === 'MTC0000000000001') {
                            if ($periodo->COD_PERIODO === $cuentacontableactivo['COD_PERIODO']) {
                                array_push($cells, WriterEntityFactory::createCell($cuentacontableactivo['SUM_DEBE'] - $cuentacontableactivo['SUM_HABER'], $style_number));
                                $encontrado = true;
                            }
                        }
                    }
                    if (!$encontrado) {
                        array_push($cells, WriterEntityFactory::createCell(0.00, $style_number));
                    }
                }
                $singleRow = WriterEntityFactory::createRow($cells);
                $writer->addRow($singleRow);
                $contador = $contador + 1;
            }
        }

        $cells = array(
            WriterEntityFactory::createCell('TOTAL ACTIVO CORRIENTE', $style_cabecera_sec)
        );

        foreach ($listaperiodo as $periodo) {
            foreach ($listacuentacontable as $cuentacontableactivo) {
                if ($periodo->COD_PERIODO === $cuentacontableactivo['COD_PERIODO'] and $cuentacontableactivo['tipo_cuenta_balance_id'] === 'MTC0000000000001') {
                    $sumatotal = $sumatotal + ($cuentacontableactivo['SUM_DEBE'] - $cuentacontableactivo['SUM_HABER']);
                }
            }
            array_push($cells, WriterEntityFactory::createCell($sumatotal, $style_number_sec));
            $sumatotal = 0.0;
        }

        /** AGREGAR TOTAL CABECERA EXCEL */
        $singleRow = WriterEntityFactory::createRow($cells);
        $writer->addRow($singleRow);
        $contador = $contador + 1;

        //ACTIVO NO CORRIENTE

        $cuenta = 0;
        $nombrecuenta = '';
        $sumatotal = 0.0;
        $encontrado = false;

        $cells = array(
            WriterEntityFactory::createCell('ACTIVO NO CORRIENTE')
        );

        /** AGREGAR CABECERA 3 EXCEL */
        $singleRow = WriterEntityFactory::createRow($cells, $style_cabecera_sec);
        $writer->addRow($singleRow);

        array_push($mergeRanges, 'A' . $contador . ':' . $letra . $contador);
        $contador = $contador + 1;

        foreach ($listacuentacontable as $cuentacontable) {
            if ($cuenta !== $cuentacontable['GRUPO'] and $cuentacontable['tipo_cuenta_balance_id'] === 'MTC0000000000002') {
                $cuenta = $cuentacontable['GRUPO'];
                $nombrecuenta = $cuentacontable['nombre'];
                $cells = array(WriterEntityFactory::createCell($nombrecuenta, $style_general));
                foreach ($listaperiodo as $periodo) {
                    $encontrado = false;
                    foreach ($listacuentacontable as $cuentacontableactivo) {
                        if ($cuenta === $cuentacontableactivo['GRUPO'] and $cuentacontableactivo['tipo_cuenta_balance_id'] === 'MTC0000000000002') {
                            if ($periodo->COD_PERIODO === $cuentacontableactivo['COD_PERIODO']) {
                                array_push($cells, WriterEntityFactory::createCell($cuentacontableactivo['SUM_DEBE'] - $cuentacontableactivo['SUM_HABER'], $style_number));
                                $encontrado = true;
                            }
                        }
                    }
                    if (!$encontrado) {
                        array_push($cells, WriterEntityFactory::createCell(0.00, $style_number));
                    }
                }
                $singleRow = WriterEntityFactory::createRow($cells);
                $writer->addRow($singleRow);
                $contador = $contador + 1;
            }
        }

        $cells = array(
            WriterEntityFactory::createCell('TOTAL ACTIVO NO CORRIENTE', $style_cabecera_sec)
        );

        foreach ($listaperiodo as $periodo) {
            foreach ($listacuentacontable as $cuentacontableactivo) {
                if ($periodo->COD_PERIODO === $cuentacontableactivo['COD_PERIODO'] and $cuentacontableactivo['tipo_cuenta_balance_id'] === 'MTC0000000000002') {
                    $sumatotal = $sumatotal + ($cuentacontableactivo['SUM_DEBE'] - $cuentacontableactivo['SUM_HABER']);
                }
            }
            array_push($cells, WriterEntityFactory::createCell($sumatotal, $style_number_sec));
            $sumatotal = 0.0;
        }

        /** AGREGAR TOTAL CABECERA EXCEL */
        $singleRow = WriterEntityFactory::createRow($cells);
        $writer->addRow($singleRow);
        $contador = $contador + 1;

        $cells = array(
            WriterEntityFactory::createCell('TOTAL ACTIVO', $style_cabecera_pr)
        );

        foreach ($listaperiodo as $periodo) {
            foreach ($listacuentacontable as $cuentacontableactivo) {
                if ($periodo->COD_PERIODO === $cuentacontableactivo['COD_PERIODO'] and in_array($cuentacontableactivo['tipo_cuenta_balance_id'], array("MTC0000000000001", "MTC0000000000002"))) {
                    $sumatotal = $sumatotal + ($cuentacontableactivo['SUM_DEBE'] - $cuentacontableactivo['SUM_HABER']);
                }
            }
            array_push($cells, WriterEntityFactory::createCell($sumatotal, $style_number_pr));
            $sumatotal = 0.0;
        }

        /** AGREGAR TOTAL CABECERA EXCEL */
        $singleRow = WriterEntityFactory::createRow($cells);
        $writer->addRow($singleRow);
        $contador = $contador + 1;

        $cells = array(
            WriterEntityFactory::createCell('')
        );

        foreach ($listaperiodo as $periodo) {
            array_push($cells, WriterEntityFactory::createCell(''));
        }

        /** AGREGAR CABECERA 3 EXCEL */
        $singleRow = WriterEntityFactory::createRow($cells, $style_cabecera_sec);
        $writer->addRow($singleRow);

        array_push($mergeRanges, 'A' . $contador . ':' . $letra . $contador);
        $contador = $contador + 1;

        //PASIVO

        $cuenta = 0;
        $nombrecuenta = '';
        $sumatotal = 0.0;
        $encontrado = false;

        //PASIVO CORRIENTE

        $cells = array(
            WriterEntityFactory::createCell('PASIVO')
        );

        foreach ($listaperiodo as $periodo) {
            array_push($cells, WriterEntityFactory::createCell($periodo->TXT_NOMBRE . ' / ' . $periodo->COD_ANIO));
        }

        /** AGREGAR CABECERA 2 EXCEL */
        $singleRow = WriterEntityFactory::createRow($cells, $style_cabecera_pr);
        $writer->addRow($singleRow);

        $contador = $contador + 1;

        $cells = array(
            WriterEntityFactory::createCell('PASIVO CORRIENTE')
        );

        /** AGREGAR CABECERA 3 EXCEL */
        $singleRow = WriterEntityFactory::createRow($cells, $style_cabecera_sec);
        $writer->addRow($singleRow);

        array_push($mergeRanges, 'A' . $contador . ':' . $letra . $contador);
        $contador = $contador + 1;

        foreach ($listacuentacontable as $cuentacontable) {
            if ($cuenta !== $cuentacontable['GRUPO'] and $cuentacontable['tipo_cuenta_balance_id'] === 'MTC0000000000003') {
                $cuenta = $cuentacontable['GRUPO'];
                $nombrecuenta = $cuentacontable['nombre'];
                $cells = array(WriterEntityFactory::createCell($nombrecuenta, $style_general));
                foreach ($listaperiodo as $periodo) {
                    $encontrado = false;
                    foreach ($listacuentacontable as $cuentacontableactivo) {
                        if ($cuenta === $cuentacontableactivo['GRUPO'] and $cuentacontableactivo['tipo_cuenta_balance_id'] === 'MTC0000000000003') {
                            if ($periodo->COD_PERIODO === $cuentacontableactivo['COD_PERIODO']) {
                                array_push($cells, WriterEntityFactory::createCell($cuentacontableactivo['SUM_DEBE'] - $cuentacontableactivo['SUM_HABER'], $style_number));
                                $encontrado = true;
                            }
                        }
                    }
                    if (!$encontrado) {
                        array_push($cells, WriterEntityFactory::createCell(0.00, $style_number));
                    }
                }
                $singleRow = WriterEntityFactory::createRow($cells);
                $writer->addRow($singleRow);
                $contador = $contador + 1;
            }
        }

        $cells = array(
            WriterEntityFactory::createCell('TOTAL PASIVO CORRIENTE', $style_cabecera_sec)
        );

        foreach ($listaperiodo as $periodo) {
            foreach ($listacuentacontable as $cuentacontableactivo) {
                if ($periodo->COD_PERIODO === $cuentacontableactivo['COD_PERIODO'] and $cuentacontableactivo['tipo_cuenta_balance_id'] === 'MTC0000000000003') {
                    $sumatotal = $sumatotal + ($cuentacontableactivo['SUM_DEBE'] - $cuentacontableactivo['SUM_HABER']);
                }
            }
            array_push($cells, WriterEntityFactory::createCell($sumatotal, $style_number_sec));
            $sumatotal = 0.0;
        }

        /** AGREGAR TOTAL CABECERA EXCEL */
        $singleRow = WriterEntityFactory::createRow($cells);
        $writer->addRow($singleRow);
        $contador = $contador + 1;

        //PASIVO NO CORRIENTE

        $cuenta = 0;
        $nombrecuenta = '';
        $sumatotal = 0.0;
        $encontrado = false;

        $cells = array(
            WriterEntityFactory::createCell('PASIVO NO CORRIENTE')
        );

        /** AGREGAR CABECERA 3 EXCEL */
        $singleRow = WriterEntityFactory::createRow($cells, $style_cabecera_sec);
        $writer->addRow($singleRow);

        array_push($mergeRanges, 'A' . $contador . ':' . $letra . $contador);
        $contador = $contador + 1;

        foreach ($listacuentacontable as $cuentacontable) {
            if ($cuenta !== $cuentacontable['GRUPO'] and $cuentacontable['tipo_cuenta_balance_id'] === 'MTC0000000000004') {
                $cuenta = $cuentacontable['GRUPO'];
                $nombrecuenta = $cuentacontable['nombre'];
                $cells = array(WriterEntityFactory::createCell($nombrecuenta, $style_general));
                foreach ($listaperiodo as $periodo) {
                    $encontrado = false;
                    foreach ($listacuentacontable as $cuentacontableactivo) {
                        if ($cuenta === $cuentacontableactivo['GRUPO'] and $cuentacontableactivo['tipo_cuenta_balance_id'] === 'MTC0000000000004') {
                            if ($periodo->COD_PERIODO === $cuentacontableactivo['COD_PERIODO']) {
                                array_push($cells, WriterEntityFactory::createCell($cuentacontableactivo['SUM_DEBE'] - $cuentacontableactivo['SUM_HABER'], $style_number));
                                $encontrado = true;
                            }
                        }
                    }
                    if (!$encontrado) {
                        array_push($cells, WriterEntityFactory::createCell(0.00, $style_number));
                    }
                }
                $singleRow = WriterEntityFactory::createRow($cells);
                $writer->addRow($singleRow);
                $contador = $contador + 1;
            }
        }

        $cells = array(
            WriterEntityFactory::createCell('TOTAL PASIVO NO CORRIENTE', $style_cabecera_sec)
        );

        foreach ($listaperiodo as $periodo) {
            foreach ($listacuentacontable as $cuentacontableactivo) {
                if ($periodo->COD_PERIODO === $cuentacontableactivo['COD_PERIODO'] and $cuentacontableactivo['tipo_cuenta_balance_id'] === 'MTC0000000000004') {
                    $sumatotal = $sumatotal + ($cuentacontableactivo['SUM_DEBE'] - $cuentacontableactivo['SUM_HABER']);
                }
            }
            array_push($cells, WriterEntityFactory::createCell($sumatotal, $style_number_sec));
            $sumatotal = 0.0;
        }

        /** AGREGAR TOTAL CABECERA EXCEL */
        $singleRow = WriterEntityFactory::createRow($cells);
        $writer->addRow($singleRow);
        $contador = $contador + 1;

        $cells = array(
            WriterEntityFactory::createCell('TOTAL PASIVO', $style_cabecera_pr)
        );

        foreach ($listaperiodo as $periodo) {
            foreach ($listacuentacontable as $cuentacontableactivo) {
                if ($periodo->COD_PERIODO === $cuentacontableactivo['COD_PERIODO'] and in_array($cuentacontableactivo['tipo_cuenta_balance_id'], array("MTC0000000000003", "MTC0000000000004"))) {
                    $sumatotal = $sumatotal + ($cuentacontableactivo['SUM_DEBE'] - $cuentacontableactivo['SUM_HABER']);
                }
            }
            array_push($cells, WriterEntityFactory::createCell($sumatotal, $style_number_pr));
            $sumatotal = 0.0;
        }

        /** AGREGAR TOTAL CABECERA EXCEL */
        $singleRow = WriterEntityFactory::createRow($cells);
        $writer->addRow($singleRow);
        $contador = $contador + 1;

        //PATRIMONIO

        $cuenta = 0;
        $nombrecuenta = '';
        $sumatotal = 0.0;
        $encontrado = false;

        $cells = array(
            WriterEntityFactory::createCell('PATRIMONIO NETO')
        );

        /** AGREGAR CABECERA 3 EXCEL */
        $singleRow = WriterEntityFactory::createRow($cells, $style_cabecera_pr);
        $writer->addRow($singleRow);

        array_push($mergeRanges, 'A' . $contador . ':' . $letra . $contador);
        $contador = $contador + 1;

        foreach ($listacuentacontable as $cuentacontable) {
            if ($cuenta !== $cuentacontable['GRUPO'] and $cuentacontable['tipo_cuenta_balance_id'] === 'MTC0000000000005') {
                $cuenta = $cuentacontable['GRUPO'];
                $nombrecuenta = $cuentacontable['nombre'];
                $cells = array(WriterEntityFactory::createCell($nombrecuenta, $style_general));
                foreach ($listaperiodo as $periodo) {
                    $encontrado = false;
                    foreach ($listacuentacontable as $cuentacontableactivo) {
                        if ($cuenta === $cuentacontableactivo['GRUPO'] and $cuentacontableactivo['tipo_cuenta_balance_id'] === 'MTC0000000000005') {
                            if ($periodo->COD_PERIODO === $cuentacontableactivo['COD_PERIODO']) {
                                array_push($cells, WriterEntityFactory::createCell($cuentacontableactivo['SUM_DEBE'] - $cuentacontableactivo['SUM_HABER'], $style_number));
                                $encontrado = true;
                            }
                        }
                    }
                    if (!$encontrado) {
                        array_push($cells, WriterEntityFactory::createCell(0.00, $style_number));
                    }
                }
                $singleRow = WriterEntityFactory::createRow($cells);
                $writer->addRow($singleRow);
                $contador = $contador + 1;
            }
        }

        $cells = array(
            WriterEntityFactory::createCell('TOTAL PATRIMONIO NETO', $style_cabecera_pr)
        );

        foreach ($listaperiodo as $periodo) {
            foreach ($listacuentacontable as $cuentacontableactivo) {
                if ($periodo->COD_PERIODO === $cuentacontableactivo['COD_PERIODO'] and $cuentacontableactivo['tipo_cuenta_balance_id'] === 'MTC0000000000005') {
                    $sumatotal = $sumatotal + ($cuentacontableactivo['SUM_DEBE'] - $cuentacontableactivo['SUM_HABER']);
                }
            }
            array_push($cells, WriterEntityFactory::createCell($sumatotal, $style_number_pr));
            $sumatotal = 0.0;
        }

        /** AGREGAR TOTAL CABECERA EXCEL */
        $singleRow = WriterEntityFactory::createRow($cells);
        $writer->addRow($singleRow);
        $contador = $contador + 1;

        $cells = array(
            WriterEntityFactory::createCell('TOTAL PASIVO Y PATRIMONIO NETO', $style_cabecera_pr)
        );

        foreach ($listaperiodo as $periodo) {
            foreach ($listacuentacontable as $cuentacontableactivo) {
                if ($periodo->COD_PERIODO === $cuentacontableactivo['COD_PERIODO'] and in_array($cuentacontableactivo['tipo_cuenta_balance_id'], array("MTC0000000000003", "MTC0000000000004", "MTC0000000000005"))) {
                    $sumatotal = $sumatotal + ($cuentacontableactivo['SUM_DEBE'] - $cuentacontableactivo['SUM_HABER']);
                }
            }
            array_push($cells, WriterEntityFactory::createCell($sumatotal, $style_number_pr));
            $sumatotal = 0.0;
        }

        /** AGREGAR TOTAL CABECERA EXCEL */
        $singleRow = WriterEntityFactory::createRow($cells);
        $writer->addRow($singleRow);
        $contador = $contador + 1;

        $newSheet1->setMergeRanges($mergeRanges);

        $writer->close();

    }

    public function llenarexceldetallado($path, $listaperiodo, $listacuentacontable, $listacuentacontabledetalle, $listacuentacontabledetallecabecera)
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
            ->setBackgroundColor(Color::rgb(29, 58, 109))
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
            ->setFormat('0.00000000')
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

        $style_cabecera_pr = (new StyleBuilder())
            ->setFontName('Cambria')
            ->setFontBold()
            ->setFontSize(9)
            ->setFontColor(Color::BLACK)
            ->setShouldWrapText(false)
            ->setCellAlignment(CellAlignment::LEFT)
            ->setBorder($border)
            ->setBackgroundColor(Color::rgb(95, 153, 245))
            ->build();

        $style_number_pr = (new StyleBuilder())
            ->setFontName('Cambria')
            ->setFormat('0.00000000')
            ->setFontBold()
            ->setFontSize(9)
            ->setFontColor(Color::BLACK)
            ->setShouldWrapText(false)
            ->setCellAlignment(CellAlignment::RIGHT)
            ->setBorder($border)
            ->setBackgroundColor(Color::rgb(95, 153, 245))
            ->build();

        $style_cabecera_sec = (new StyleBuilder())
            ->setFontName('Cambria')
            ->setFontBold()
            ->setFontSize(9)
            ->setFontColor(Color::BLACK)
            ->setShouldWrapText(false)
            ->setCellAlignment(CellAlignment::LEFT)
            ->setBorder($border)
            ->setBackgroundColor(Color::rgb(173, 216, 230))
            ->build();

        $style_number_sec = (new StyleBuilder())
            ->setFontName('Cambria')
            ->setFormat('0.00000000')
            ->setFontBold()
            ->setFontSize(9)
            ->setFontColor(Color::BLACK)
            ->setShouldWrapText(false)
            ->setCellAlignment(CellAlignment::RIGHT)
            ->setBorder($border)
            ->setBackgroundColor(Color::rgb(173, 216, 230))
            ->build();

        $style_cabecera_ter = (new StyleBuilder())
            ->setFontName('Cambria')
            ->setFontBold()
            ->setFontSize(9)
            ->setFontColor(Color::BLACK)
            ->setShouldWrapText(false)
            ->setCellAlignment(CellAlignment::LEFT)
            ->setBorder($border)
            ->setBackgroundColor(Color::rgb(59, 196, 250))
            ->build();

        $style_number_ter = (new StyleBuilder())
            ->setFontName('Cambria')
            ->setFormat('0.00000000')
            ->setFontBold()
            ->setFontSize(9)
            ->setFontColor(Color::BLACK)
            ->setShouldWrapText(false)
            ->setCellAlignment(CellAlignment::RIGHT)
            ->setBorder($border)
            ->setBackgroundColor(Color::rgb(59, 196, 250))
            ->build();

        $cuenta = 0;
        $nombrecuenta = '';
        $sumatotal = 0.0;
        $encontrado = false;
        $contador = 1;

        $cuentasecundario = 0;
        $cuentasecundariocomparacion = 0;
        $nombrecuentasecundario = '';
        $encontradosecundario = false;

        $newSheet1 = $writer->getCurrentSheet();
        $newSheet1->setName('A SF');
        $letra = "";
        switch (count($listaperiodo)) {
            case 1:
                $letra = "B";
                break;
            case 2:
                $letra = "C";
                break;
            case 3:
                $letra = "D";
                break;
            case 4:
                $letra = "E";
                break;
            case 5:
                $letra = "F";
                break;
            case 6:
                $letra = "G";
                break;
            case 7:
                $letra = "H";
                break;
            case 8:
                $letra = "I";
                break;
            case 9:
                $letra = "J";
                break;
            case 10:
                $letra = "K";
                break;
            case 11:
                $letra = "L";
                break;
            case 12:
                $letra = "M";
                break;
        }
        $mergeRanges = array('A' . $contador . ':' . $letra . $contador); // you can list the cells you want to merge like this ['A1:A4','A1:E1']

        $cells = array(
            WriterEntityFactory::createCell('ESTADO DE SITUACIÓN FINANCIERA')
        );

        /** AGREGAR CABECERA EXCEL */
        $singleRow = WriterEntityFactory::createRow($cells, $style_cabecera);
        $writer->addRow($singleRow);

        $contador = $contador + 1;

        $cells = array(
            WriterEntityFactory::createCell('ACTIVO')
        );

        foreach ($listaperiodo as $periodo) {
            array_push($cells, WriterEntityFactory::createCell($periodo->TXT_NOMBRE . ' / ' . $periodo->COD_ANIO));
        }

        /** AGREGAR CABECERA 2 EXCEL */
        $singleRow = WriterEntityFactory::createRow($cells, $style_cabecera_pr);
        $writer->addRow($singleRow);

        $contador = $contador + 1;

        $cells = array(
            WriterEntityFactory::createCell('ACTIVO CORRIENTE')
        );

        /** AGREGAR CABECERA 3 EXCEL */
        $singleRow = WriterEntityFactory::createRow($cells, $style_cabecera_sec);
        $writer->addRow($singleRow);

        array_push($mergeRanges, 'A' . $contador . ':' . $letra . $contador);
        $contador = $contador + 1;

        foreach ($listacuentacontable as $cuentacontable) {
            if ($cuenta !== $cuentacontable['GRUPO'] and $cuentacontable['tipo_cuenta_balance_id'] === 'MTC0000000000001') {
                $cuenta = $cuentacontable['GRUPO'];
                $nombrecuenta = $cuentacontable['nombre'];
                $cells = array(WriterEntityFactory::createCell($nombrecuenta, $style_cabecera_ter));
                foreach ($listaperiodo as $periodo) {
                    $encontrado = false;
                    foreach ($listacuentacontable as $cuentacontableactivo) {
                        if ($cuenta === $cuentacontableactivo['GRUPO'] and $cuentacontableactivo['tipo_cuenta_balance_id'] === 'MTC0000000000001') {
                            if ($periodo->COD_PERIODO === $cuentacontableactivo['COD_PERIODO']) {
                                array_push($cells, WriterEntityFactory::createCell($cuentacontableactivo['SUM_DEBE'] - $cuentacontableactivo['SUM_HABER'], $style_number_ter));
                                $encontrado = true;
                            }
                        }
                    }
                    if (!$encontrado) {
                        array_push($cells, WriterEntityFactory::createCell(0.00, $style_number_ter));
                    }
                }
                $singleRow = WriterEntityFactory::createRow($cells);
                $writer->addRow($singleRow);
                $contador = $contador + 1;

                foreach ($listacuentacontabledetallecabecera as $cuentacontabledetallecabecera) {
                    if ($cuenta === $cuentacontabledetallecabecera['GRUPO'] and $cuentacontabledetallecabecera['TIPO_CUENTA_BALANCE_ID'] === 'MTC0000000000001') {
                        $cuentasecundario = $cuentacontabledetallecabecera['NRO_CUENTA'];
                        $nombrecuentasecundario = $cuentacontabledetallecabecera['CUENTA_PRINCIPAL'];
                        $cells = array(WriterEntityFactory::createCell($nombrecuentasecundario, $style_general));
                        foreach ($listaperiodo as $periodo) {
                            $encontradosecundario = false;
                            foreach ($listacuentacontabledetalle as $cuentacontableactivo) {
                                if ($cuentasecundario === $cuentacontableactivo['NRO_CUENTA'] and $cuenta === $cuentacontableactivo['GRUPO'] and $cuentacontableactivo['TIPO_CUENTA_BALANCE_ID'] === 'MTC0000000000001') {
                                    $cuentasecundariocomparacion = $cuentacontableactivo['NRO_CUENTA'];
                                    if ($periodo->COD_PERIODO === $cuentacontableactivo['COD_PERIODO']) {
                                        array_push($cells, WriterEntityFactory::createCell($cuentacontableactivo['SUM_DEBE'] - $cuentacontableactivo['SUM_HABER'], $style_number));
                                        $encontradosecundario = true;
                                    }
                                }
                            }
                            if (!$encontradosecundario) {
                                array_push($cells, WriterEntityFactory::createCell(0.00, $style_number));
                            }
                        }
                        $singleRow = WriterEntityFactory::createRow($cells);
                        $writer->addRow($singleRow);
                        $contador = $contador + 1;
                    }
                }

            }
        }

        $cells = array(
            WriterEntityFactory::createCell('TOTAL ACTIVO CORRIENTE', $style_cabecera_sec)
        );

        foreach ($listaperiodo as $periodo) {
            foreach ($listacuentacontable as $cuentacontableactivo) {
                if ($periodo->COD_PERIODO === $cuentacontableactivo['COD_PERIODO'] and $cuentacontableactivo['tipo_cuenta_balance_id'] === 'MTC0000000000001') {
                    $sumatotal = $sumatotal + ($cuentacontableactivo['SUM_DEBE'] - $cuentacontableactivo['SUM_HABER']);
                }
            }
            array_push($cells, WriterEntityFactory::createCell($sumatotal, $style_number_sec));
            $sumatotal = 0.0;
        }

        /** AGREGAR TOTAL CABECERA EXCEL */
        $singleRow = WriterEntityFactory::createRow($cells);
        $writer->addRow($singleRow);
        $contador = $contador + 1;

        //ACTIVO NO CORRIENTE

        $cuenta = 0;
        $nombrecuenta = '';
        $sumatotal = 0.0;
        $encontrado = false;

        $cuentasecundario = 0;
        $cuentasecundariocomparacion = 0;
        $nombrecuentasecundario = '';
        $encontradosecundario = false;

        $cells = array(
            WriterEntityFactory::createCell('ACTIVO NO CORRIENTE')
        );

        /** AGREGAR CABECERA 3 EXCEL */
        $singleRow = WriterEntityFactory::createRow($cells, $style_cabecera_sec);
        $writer->addRow($singleRow);

        array_push($mergeRanges, 'A' . $contador . ':' . $letra . $contador);
        $contador = $contador + 1;

        foreach ($listacuentacontable as $cuentacontable) {
            if ($cuenta !== $cuentacontable['GRUPO'] and $cuentacontable['tipo_cuenta_balance_id'] === 'MTC0000000000002') {
                $cuenta = $cuentacontable['GRUPO'];
                $nombrecuenta = $cuentacontable['nombre'];
                $cells = array(WriterEntityFactory::createCell($nombrecuenta, $style_cabecera_ter));
                foreach ($listaperiodo as $periodo) {
                    $encontrado = false;
                    foreach ($listacuentacontable as $cuentacontableactivo) {
                        if ($cuenta === $cuentacontableactivo['GRUPO'] and $cuentacontableactivo['tipo_cuenta_balance_id'] === 'MTC0000000000002') {
                            if ($periodo->COD_PERIODO === $cuentacontableactivo['COD_PERIODO']) {
                                array_push($cells, WriterEntityFactory::createCell($cuentacontableactivo['SUM_DEBE'] - $cuentacontableactivo['SUM_HABER'], $style_number_ter));
                                $encontrado = true;
                            }
                        }
                    }
                    if (!$encontrado) {
                        array_push($cells, WriterEntityFactory::createCell(0.00, $style_number_ter));
                    }
                }
                $singleRow = WriterEntityFactory::createRow($cells);
                $writer->addRow($singleRow);
                $contador = $contador + 1;

                foreach ($listacuentacontabledetallecabecera as $cuentacontabledetallecabecera) {
                    if ($cuenta === $cuentacontabledetallecabecera['GRUPO'] and $cuentacontabledetallecabecera['TIPO_CUENTA_BALANCE_ID'] === 'MTC0000000000002') {
                        $cuentasecundario = $cuentacontabledetallecabecera['NRO_CUENTA'];
                        $nombrecuentasecundario = $cuentacontabledetallecabecera['CUENTA_PRINCIPAL'];
                        $cells = array(WriterEntityFactory::createCell($nombrecuentasecundario, $style_general));
                        foreach ($listaperiodo as $periodo) {
                            $encontradosecundario = false;
                            foreach ($listacuentacontabledetalle as $cuentacontableactivo) {
                                if ($cuentasecundario === $cuentacontableactivo['NRO_CUENTA'] and $cuenta === $cuentacontableactivo['GRUPO'] and $cuentacontableactivo['TIPO_CUENTA_BALANCE_ID'] === 'MTC0000000000002') {
                                    $cuentasecundariocomparacion = $cuentacontableactivo['NRO_CUENTA'];
                                    if ($periodo->COD_PERIODO === $cuentacontableactivo['COD_PERIODO']) {
                                        array_push($cells, WriterEntityFactory::createCell($cuentacontableactivo['SUM_DEBE'] - $cuentacontableactivo['SUM_HABER'], $style_number));
                                        $encontradosecundario = true;
                                    }
                                }
                            }
                            if (!$encontradosecundario) {
                                array_push($cells, WriterEntityFactory::createCell(0.00, $style_number));
                            }
                        }
                        $singleRow = WriterEntityFactory::createRow($cells);
                        $writer->addRow($singleRow);
                        $contador = $contador + 1;
                    }
                }
            }
        }

        $cells = array(
            WriterEntityFactory::createCell('TOTAL ACTIVO NO CORRIENTE', $style_cabecera_sec)
        );

        foreach ($listaperiodo as $periodo) {
            foreach ($listacuentacontable as $cuentacontableactivo) {
                if ($periodo->COD_PERIODO === $cuentacontableactivo['COD_PERIODO'] and $cuentacontableactivo['tipo_cuenta_balance_id'] === 'MTC0000000000002') {
                    $sumatotal = $sumatotal + ($cuentacontableactivo['SUM_DEBE'] - $cuentacontableactivo['SUM_HABER']);
                }
            }
            array_push($cells, WriterEntityFactory::createCell($sumatotal, $style_number_sec));
            $sumatotal = 0.0;
        }

        /** AGREGAR TOTAL CABECERA EXCEL */
        $singleRow = WriterEntityFactory::createRow($cells);
        $writer->addRow($singleRow);
        $contador = $contador + 1;

        $cells = array(
            WriterEntityFactory::createCell('TOTAL ACTIVO', $style_cabecera_pr)
        );

        foreach ($listaperiodo as $periodo) {
            foreach ($listacuentacontable as $cuentacontableactivo) {
                if ($periodo->COD_PERIODO === $cuentacontableactivo['COD_PERIODO'] and in_array($cuentacontableactivo['tipo_cuenta_balance_id'], array("MTC0000000000001", "MTC0000000000002"))) {
                    $sumatotal = $sumatotal + ($cuentacontableactivo['SUM_DEBE'] - $cuentacontableactivo['SUM_HABER']);
                }
            }
            array_push($cells, WriterEntityFactory::createCell($sumatotal, $style_number_pr));
            $sumatotal = 0.0;
        }

        /** AGREGAR TOTAL CABECERA EXCEL */
        $singleRow = WriterEntityFactory::createRow($cells);
        $writer->addRow($singleRow);
        $contador = $contador + 1;

        $cells = array(
            WriterEntityFactory::createCell('')
        );

        foreach ($listaperiodo as $periodo) {
            array_push($cells, WriterEntityFactory::createCell(''));
        }

        /** AGREGAR CABECERA 3 EXCEL */
        $singleRow = WriterEntityFactory::createRow($cells, $style_cabecera_sec);
        $writer->addRow($singleRow);

        array_push($mergeRanges, 'A' . $contador . ':' . $letra . $contador);
        $contador = $contador + 1;

        //PASIVO

        $cuenta = 0;
        $nombrecuenta = '';
        $sumatotal = 0.0;
        $encontrado = false;

        $cuentasecundario = 0;
        $cuentasecundariocomparacion = 0;
        $nombrecuentasecundario = '';
        $encontradosecundario = false;

        //PASIVO CORRIENTE

        $cells = array(
            WriterEntityFactory::createCell('PASIVO')
        );

        foreach ($listaperiodo as $periodo) {
            array_push($cells, WriterEntityFactory::createCell($periodo->TXT_NOMBRE . ' / ' . $periodo->COD_ANIO));
        }

        /** AGREGAR CABECERA 2 EXCEL */
        $singleRow = WriterEntityFactory::createRow($cells, $style_cabecera_pr);
        $writer->addRow($singleRow);

        $contador = $contador + 1;

        $cells = array(
            WriterEntityFactory::createCell('PASIVO CORRIENTE')
        );

        /** AGREGAR CABECERA 3 EXCEL */
        $singleRow = WriterEntityFactory::createRow($cells, $style_cabecera_sec);
        $writer->addRow($singleRow);

        array_push($mergeRanges, 'A' . $contador . ':' . $letra . $contador);
        $contador = $contador + 1;

        foreach ($listacuentacontable as $cuentacontable) {
            if ($cuenta !== $cuentacontable['GRUPO'] and $cuentacontable['tipo_cuenta_balance_id'] === 'MTC0000000000003') {
                $cuenta = $cuentacontable['GRUPO'];
                $nombrecuenta = $cuentacontable['nombre'];
                $cells = array(WriterEntityFactory::createCell($nombrecuenta, $style_cabecera_ter));
                foreach ($listaperiodo as $periodo) {
                    $encontrado = false;
                    foreach ($listacuentacontable as $cuentacontableactivo) {
                        if ($cuenta === $cuentacontableactivo['GRUPO'] and $cuentacontableactivo['tipo_cuenta_balance_id'] === 'MTC0000000000003') {
                            if ($periodo->COD_PERIODO === $cuentacontableactivo['COD_PERIODO']) {
                                array_push($cells, WriterEntityFactory::createCell($cuentacontableactivo['SUM_DEBE'] - $cuentacontableactivo['SUM_HABER'], $style_number_ter));
                                $encontrado = true;
                            }
                        }
                    }
                    if (!$encontrado) {
                        array_push($cells, WriterEntityFactory::createCell(0.00, $style_number_ter));
                    }
                }
                $singleRow = WriterEntityFactory::createRow($cells);
                $writer->addRow($singleRow);
                $contador = $contador + 1;

                foreach ($listacuentacontabledetallecabecera as $cuentacontabledetallecabecera) {
                    if ($cuenta === $cuentacontabledetallecabecera['GRUPO'] and $cuentacontabledetallecabecera['TIPO_CUENTA_BALANCE_ID'] === 'MTC0000000000003') {
                        $cuentasecundario = $cuentacontabledetallecabecera['NRO_CUENTA'];
                        $nombrecuentasecundario = $cuentacontabledetallecabecera['CUENTA_PRINCIPAL'];
                        $cells = array(WriterEntityFactory::createCell($nombrecuentasecundario, $style_general));
                        foreach ($listaperiodo as $periodo) {
                            $encontradosecundario = false;
                            foreach ($listacuentacontabledetalle as $cuentacontableactivo) {
                                if ($cuentasecundario === $cuentacontableactivo['NRO_CUENTA'] and $cuenta === $cuentacontableactivo['GRUPO'] and $cuentacontableactivo['TIPO_CUENTA_BALANCE_ID'] === 'MTC0000000000003') {
                                    $cuentasecundariocomparacion = $cuentacontableactivo['NRO_CUENTA'];
                                    if ($periodo->COD_PERIODO === $cuentacontableactivo['COD_PERIODO']) {
                                        array_push($cells, WriterEntityFactory::createCell($cuentacontableactivo['SUM_DEBE'] - $cuentacontableactivo['SUM_HABER'], $style_number));
                                        $encontradosecundario = true;
                                    }
                                }
                            }
                            if (!$encontradosecundario) {
                                array_push($cells, WriterEntityFactory::createCell(0.00, $style_number));
                            }
                        }
                        $singleRow = WriterEntityFactory::createRow($cells);
                        $writer->addRow($singleRow);
                        $contador = $contador + 1;
                    }
                }

            }
        }

        $cells = array(
            WriterEntityFactory::createCell('TOTAL PASIVO CORRIENTE', $style_cabecera_sec)
        );

        foreach ($listaperiodo as $periodo) {
            foreach ($listacuentacontable as $cuentacontableactivo) {
                if ($periodo->COD_PERIODO === $cuentacontableactivo['COD_PERIODO'] and $cuentacontableactivo['tipo_cuenta_balance_id'] === 'MTC0000000000003') {
                    $sumatotal = $sumatotal + ($cuentacontableactivo['SUM_DEBE'] - $cuentacontableactivo['SUM_HABER']);
                }
            }
            array_push($cells, WriterEntityFactory::createCell($sumatotal, $style_number_sec));
            $sumatotal = 0.0;
        }

        /** AGREGAR TOTAL CABECERA EXCEL */
        $singleRow = WriterEntityFactory::createRow($cells);
        $writer->addRow($singleRow);
        $contador = $contador + 1;

        //PASIVO NO CORRIENTE

        $cuenta = 0;
        $nombrecuenta = '';
        $sumatotal = 0.0;
        $encontrado = false;

        $cuentasecundario = 0;
        $cuentasecundariocomparacion = 0;
        $nombrecuentasecundario = '';
        $encontradosecundario = false;

        $cells = array(
            WriterEntityFactory::createCell('PASIVO NO CORRIENTE')
        );

        /** AGREGAR CABECERA 3 EXCEL */
        $singleRow = WriterEntityFactory::createRow($cells, $style_cabecera_sec);
        $writer->addRow($singleRow);

        array_push($mergeRanges, 'A' . $contador . ':' . $letra . $contador);
        $contador = $contador + 1;

        foreach ($listacuentacontable as $cuentacontable) {
            if ($cuenta !== $cuentacontable['GRUPO'] and $cuentacontable['tipo_cuenta_balance_id'] === 'MTC0000000000004') {
                $cuenta = $cuentacontable['GRUPO'];
                $nombrecuenta = $cuentacontable['nombre'];
                $cells = array(WriterEntityFactory::createCell($nombrecuenta, $style_cabecera_ter));
                foreach ($listaperiodo as $periodo) {
                    $encontrado = false;
                    foreach ($listacuentacontable as $cuentacontableactivo) {
                        if ($cuenta === $cuentacontableactivo['GRUPO'] and $cuentacontableactivo['tipo_cuenta_balance_id'] === 'MTC0000000000004') {
                            if ($periodo->COD_PERIODO === $cuentacontableactivo['COD_PERIODO']) {
                                array_push($cells, WriterEntityFactory::createCell($cuentacontableactivo['SUM_DEBE'] - $cuentacontableactivo['SUM_HABER'], $style_number_ter));
                                $encontrado = true;
                            }
                        }
                    }
                    if (!$encontrado) {
                        array_push($cells, WriterEntityFactory::createCell(0.00, $style_number_ter));
                    }
                }
                $singleRow = WriterEntityFactory::createRow($cells);
                $writer->addRow($singleRow);
                $contador = $contador + 1;

                foreach ($listacuentacontabledetallecabecera as $cuentacontabledetallecabecera) {
                    if ($cuenta === $cuentacontabledetallecabecera['GRUPO'] and $cuentacontabledetallecabecera['TIPO_CUENTA_BALANCE_ID'] === 'MTC0000000000004') {
                        $cuentasecundario = $cuentacontabledetallecabecera['NRO_CUENTA'];
                        $nombrecuentasecundario = $cuentacontabledetallecabecera['CUENTA_PRINCIPAL'];
                        $cells = array(WriterEntityFactory::createCell($nombrecuentasecundario, $style_general));
                        foreach ($listaperiodo as $periodo) {
                            $encontradosecundario = false;
                            foreach ($listacuentacontabledetalle as $cuentacontableactivo) {
                                if ($cuentasecundario === $cuentacontableactivo['NRO_CUENTA'] and $cuenta === $cuentacontableactivo['GRUPO'] and $cuentacontableactivo['TIPO_CUENTA_BALANCE_ID'] === 'MTC0000000000004') {
                                    $cuentasecundariocomparacion = $cuentacontableactivo['NRO_CUENTA'];
                                    if ($periodo->COD_PERIODO === $cuentacontableactivo['COD_PERIODO']) {
                                        array_push($cells, WriterEntityFactory::createCell($cuentacontableactivo['SUM_DEBE'] - $cuentacontableactivo['SUM_HABER'], $style_number));
                                        $encontradosecundario = true;
                                    }
                                }
                            }
                            if (!$encontradosecundario) {
                                array_push($cells, WriterEntityFactory::createCell(0.00, $style_number));
                            }
                        }
                        $singleRow = WriterEntityFactory::createRow($cells);
                        $writer->addRow($singleRow);
                        $contador = $contador + 1;
                    }
                }

            }
        }

        $cells = array(
            WriterEntityFactory::createCell('TOTAL PASIVO NO CORRIENTE', $style_cabecera_sec)
        );

        foreach ($listaperiodo as $periodo) {
            foreach ($listacuentacontable as $cuentacontableactivo) {
                if ($periodo->COD_PERIODO === $cuentacontableactivo['COD_PERIODO'] and $cuentacontableactivo['tipo_cuenta_balance_id'] === 'MTC0000000000004') {
                    $sumatotal = $sumatotal + ($cuentacontableactivo['SUM_DEBE'] - $cuentacontableactivo['SUM_HABER']);
                }
            }
            array_push($cells, WriterEntityFactory::createCell($sumatotal, $style_number_sec));
            $sumatotal = 0.0;
        }

        /** AGREGAR TOTAL CABECERA EXCEL */
        $singleRow = WriterEntityFactory::createRow($cells);
        $writer->addRow($singleRow);
        $contador = $contador + 1;

        $cells = array(
            WriterEntityFactory::createCell('TOTAL PASIVO', $style_cabecera_pr)
        );

        foreach ($listaperiodo as $periodo) {
            foreach ($listacuentacontable as $cuentacontableactivo) {
                if ($periodo->COD_PERIODO === $cuentacontableactivo['COD_PERIODO'] and in_array($cuentacontableactivo['tipo_cuenta_balance_id'], array("MTC0000000000003", "MTC0000000000004"))) {
                    $sumatotal = $sumatotal + ($cuentacontableactivo['SUM_DEBE'] - $cuentacontableactivo['SUM_HABER']);
                }
            }
            array_push($cells, WriterEntityFactory::createCell($sumatotal, $style_number_pr));
            $sumatotal = 0.0;
        }

        /** AGREGAR TOTAL CABECERA EXCEL */
        $singleRow = WriterEntityFactory::createRow($cells);
        $writer->addRow($singleRow);
        $contador = $contador + 1;

        //PATRIMONIO

        $cuenta = 0;
        $nombrecuenta = '';
        $sumatotal = 0.0;
        $encontrado = false;

        $cuentasecundario = 0;
        $cuentasecundariocomparacion = 0;
        $nombrecuentasecundario = '';
        $encontradosecundario = false;

        $cells = array(
            WriterEntityFactory::createCell('PATRIMONIO NETO')
        );

        /** AGREGAR CABECERA 3 EXCEL */
        $singleRow = WriterEntityFactory::createRow($cells, $style_cabecera_pr);
        $writer->addRow($singleRow);

        array_push($mergeRanges, 'A' . $contador . ':' . $letra . $contador);
        $contador = $contador + 1;

        foreach ($listacuentacontable as $cuentacontable) {
            if ($cuenta !== $cuentacontable['GRUPO'] and $cuentacontable['tipo_cuenta_balance_id'] === 'MTC0000000000005') {
                $cuenta = $cuentacontable['GRUPO'];
                $nombrecuenta = $cuentacontable['nombre'];
                $cells = array(WriterEntityFactory::createCell($nombrecuenta, $style_cabecera_ter));
                foreach ($listaperiodo as $periodo) {
                    $encontrado = false;
                    foreach ($listacuentacontable as $cuentacontableactivo) {
                        if ($cuenta === $cuentacontableactivo['GRUPO'] and $cuentacontableactivo['tipo_cuenta_balance_id'] === 'MTC0000000000005') {
                            if ($periodo->COD_PERIODO === $cuentacontableactivo['COD_PERIODO']) {
                                array_push($cells, WriterEntityFactory::createCell($cuentacontableactivo['SUM_DEBE'] - $cuentacontableactivo['SUM_HABER'], $style_number_ter));
                                $encontrado = true;
                            }
                        }
                    }
                    if (!$encontrado) {
                        array_push($cells, WriterEntityFactory::createCell(0.00, $style_number_ter));
                    }
                }
                $singleRow = WriterEntityFactory::createRow($cells);
                $writer->addRow($singleRow);
                $contador = $contador + 1;

                foreach ($listacuentacontabledetallecabecera as $cuentacontabledetallecabecera) {
                    if ($cuenta === $cuentacontabledetallecabecera['GRUPO'] and $cuentacontabledetallecabecera['TIPO_CUENTA_BALANCE_ID'] === 'MTC0000000000005') {
                        $cuentasecundario = $cuentacontabledetallecabecera['NRO_CUENTA'];
                        $nombrecuentasecundario = $cuentacontabledetallecabecera['CUENTA_PRINCIPAL'];
                        $cells = array(WriterEntityFactory::createCell($nombrecuentasecundario, $style_general));
                        foreach ($listaperiodo as $periodo) {
                            $encontradosecundario = false;
                            foreach ($listacuentacontabledetalle as $cuentacontableactivo) {
                                if ($cuentasecundario === $cuentacontableactivo['NRO_CUENTA'] and $cuenta === $cuentacontableactivo['GRUPO'] and $cuentacontableactivo['TIPO_CUENTA_BALANCE_ID'] === 'MTC0000000000005') {
                                    $cuentasecundariocomparacion = $cuentacontableactivo['NRO_CUENTA'];
                                    if ($periodo->COD_PERIODO === $cuentacontableactivo['COD_PERIODO']) {
                                        array_push($cells, WriterEntityFactory::createCell($cuentacontableactivo['SUM_DEBE'] - $cuentacontableactivo['SUM_HABER'], $style_number));
                                        $encontradosecundario = true;
                                    }
                                }
                            }
                            if (!$encontradosecundario) {
                                array_push($cells, WriterEntityFactory::createCell(0.00, $style_number));
                            }
                        }
                        $singleRow = WriterEntityFactory::createRow($cells);
                        $writer->addRow($singleRow);
                        $contador = $contador + 1;
                    }
                }

            }
        }

        $cells = array(
            WriterEntityFactory::createCell('TOTAL PATRIMONIO NETO', $style_cabecera_pr)
        );

        foreach ($listaperiodo as $periodo) {
            foreach ($listacuentacontable as $cuentacontableactivo) {
                if ($periodo->COD_PERIODO === $cuentacontableactivo['COD_PERIODO'] and $cuentacontableactivo['tipo_cuenta_balance_id'] === 'MTC0000000000005') {
                    $sumatotal = $sumatotal + ($cuentacontableactivo['SUM_DEBE'] - $cuentacontableactivo['SUM_HABER']);
                }
            }
            array_push($cells, WriterEntityFactory::createCell($sumatotal, $style_number_pr));
            $sumatotal = 0.0;
        }

        /** AGREGAR TOTAL CABECERA EXCEL */
        $singleRow = WriterEntityFactory::createRow($cells);
        $writer->addRow($singleRow);
        $contador = $contador + 1;

        $cells = array(
            WriterEntityFactory::createCell('TOTAL PASIVO Y PATRIMONIO NETO', $style_cabecera_pr)
        );

        foreach ($listaperiodo as $periodo) {
            foreach ($listacuentacontable as $cuentacontableactivo) {
                if ($periodo->COD_PERIODO === $cuentacontableactivo['COD_PERIODO'] and in_array($cuentacontableactivo['tipo_cuenta_balance_id'], array("MTC0000000000003", "MTC0000000000004", "MTC0000000000005"))) {
                    $sumatotal = $sumatotal + ($cuentacontableactivo['SUM_DEBE'] - $cuentacontableactivo['SUM_HABER']);
                }
            }
            array_push($cells, WriterEntityFactory::createCell($sumatotal, $style_number_pr));
            $sumatotal = 0.0;
        }

        /** AGREGAR TOTAL CABECERA EXCEL */
        $singleRow = WriterEntityFactory::createRow($cells);
        $writer->addRow($singleRow);
        $contador = $contador + 1;

        $newSheet1->setMergeRanges($mergeRanges);

        $writer->close();

    }

    public function llenarexcelconsolidadoa($path, $listaperiodo, $listacuentacontable)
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
            ->setBackgroundColor(Color::rgb(29, 58, 109))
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
            ->setFormat('0.00000000')
            ->setFontSize(8)
            ->setFontColor(Color::BLACK)
            ->setShouldWrapText(false)
            ->setCellAlignment(CellAlignment::RIGHT)
            ->setBorder($border)
            ->build();

        $style_cabecera_pr = (new StyleBuilder())
            ->setFontName('Cambria')
            ->setFontBold()
            ->setFontSize(9)
            ->setFontColor(Color::BLACK)
            ->setShouldWrapText(false)
            ->setCellAlignment(CellAlignment::LEFT)
            ->setBorder($border)
            ->setBackgroundColor(Color::rgb(95, 153, 245))
            ->build();

        $style_number_pr = (new StyleBuilder())
            ->setFontName('Cambria')
            ->setFormat('0.00000000')
            ->setFontBold()
            ->setFontSize(9)
            ->setFontColor(Color::BLACK)
            ->setShouldWrapText(false)
            ->setCellAlignment(CellAlignment::RIGHT)
            ->setBorder($border)
            ->setBackgroundColor(Color::rgb(95, 153, 245))
            ->build();

        $style_cabecera_sec = (new StyleBuilder())
            ->setFontName('Cambria')
            ->setFontBold()
            ->setFontSize(9)
            ->setFontColor(Color::BLACK)
            ->setShouldWrapText(false)
            ->setCellAlignment(CellAlignment::LEFT)
            ->setBorder($border)
            ->setBackgroundColor(Color::rgb(173, 216, 230))
            ->build();

        $style_number_sec = (new StyleBuilder())
            ->setFontName('Cambria')
            ->setFormat('0.00000000')
            ->setFontBold()
            ->setFontSize(9)
            ->setFontColor(Color::BLACK)
            ->setShouldWrapText(false)
            ->setCellAlignment(CellAlignment::RIGHT)
            ->setBorder($border)
            ->setBackgroundColor(Color::rgb(173, 216, 230))
            ->build();

        $newSheet1 = $writer->getCurrentSheet();
        $newSheet1->setName('SF');
        $letra = "";
        switch (count($listaperiodo)) {
            case 1:
                $letra = "B";
                break;
            case 2:
                $letra = "C";
                break;
            case 3:
                $letra = "D";
                break;
            case 4:
                $letra = "E";
                break;
            case 5:
                $letra = "F";
                break;
            case 6:
                $letra = "G";
                break;
            case 7:
                $letra = "H";
                break;
            case 8:
                $letra = "I";
                break;
            case 9:
                $letra = "J";
                break;
            case 10:
                $letra = "K";
                break;
            case 11:
                $letra = "L";
                break;
            case 12:
                $letra = "M";
                break;
        }

        $contador = 0;

        foreach ($listacuentacontable as $cuentacontable) {
            //$contador = $cuentacontable['INDICADOR'];
            switch ($cuentacontable['IND_CAB']) {
                case 'A':
                    $contador = $contador + 1;
                    $mergeRanges = array('A' . $contador . ':' . $letra . $contador);
                    $cells = array(
                        WriterEntityFactory::createCell($cuentacontable['TITULO'])
                    );
                    $singleRow = WriterEntityFactory::createRow($cells, $style_cabecera);
                    break;
                case 'B':
                    $contador = $contador + 1;
                    $cells = array(
                        WriterEntityFactory::createCell($cuentacontable['TITULO'])
                    );
                    foreach ($listaperiodo as $periodo) {
                        array_push($cells, WriterEntityFactory::createCell($periodo->TXT_NOMBRE . ' / ' . $periodo->COD_ANIO));
                    }
                    $singleRow = WriterEntityFactory::createRow($cells, $style_cabecera_pr);
                    break;
                case 'C':
                    $contador = $contador + 1;
                    array_push($mergeRanges, 'A' . $contador . ':' . $letra . $contador);
                    $cells = array(
                        WriterEntityFactory::createCell($cuentacontable['TITULO'])
                    );
                    $singleRow = WriterEntityFactory::createRow($cells, $style_cabecera_sec);
                    break;
                case 'D':
                    $contador = $contador + 1;
                    $cells = array(
                        WriterEntityFactory::createCell($cuentacontable['TITULO'], $style_general)
                    );
                    foreach ($listaperiodo as $periodo) {
                        array_push($cells, WriterEntityFactory::createCell($cuentacontable[$periodo->COD_PERIODO], $style_number));
                    }
                    $singleRow = WriterEntityFactory::createRow($cells);
                    break;
                case 'F':
                    $contador = $contador + 1;
                    $cells = array(
                        WriterEntityFactory::createCell($cuentacontable['TITULO'], $style_cabecera_sec)
                    );
                    foreach ($listaperiodo as $periodo) {
                        array_push($cells, WriterEntityFactory::createCell($cuentacontable[$periodo->COD_PERIODO], $style_number_sec));
                    }
                    $singleRow = WriterEntityFactory::createRow($cells);
                    break;
                case 'G':
                    $contador = $contador + 1;
                    $cells = array(
                        WriterEntityFactory::createCell($cuentacontable['TITULO'], $style_cabecera_pr)
                    );
                    foreach ($listaperiodo as $periodo) {
                        array_push($cells, WriterEntityFactory::createCell($cuentacontable[$periodo->COD_PERIODO], $style_number_pr));
                    }
                    $singleRow = WriterEntityFactory::createRow($cells);
                    break;
            }
            $writer->addRow($singleRow);
        }

        $newSheet1->setMergeRanges($mergeRanges);

        $writer->close();

    }

    public function llenarexceldetalladoa($path, $listaperiodo, $listacuentacontable)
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
            ->setBackgroundColor(Color::rgb(29, 58, 109))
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
            ->setFormat('0.00000000')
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

        $style_cabecera_pr = (new StyleBuilder())
            ->setFontName('Cambria')
            ->setFontBold()
            ->setFontSize(9)
            ->setFontColor(Color::BLACK)
            ->setShouldWrapText(false)
            ->setCellAlignment(CellAlignment::LEFT)
            ->setBorder($border)
            ->setBackgroundColor(Color::rgb(95, 153, 245))
            ->build();

        $style_number_pr = (new StyleBuilder())
            ->setFontName('Cambria')
            ->setFormat('0.00000000')
            ->setFontBold()
            ->setFontSize(9)
            ->setFontColor(Color::BLACK)
            ->setShouldWrapText(false)
            ->setCellAlignment(CellAlignment::RIGHT)
            ->setBorder($border)
            ->setBackgroundColor(Color::rgb(95, 153, 245))
            ->build();

        $style_cabecera_sec = (new StyleBuilder())
            ->setFontName('Cambria')
            ->setFontBold()
            ->setFontSize(9)
            ->setFontColor(Color::BLACK)
            ->setShouldWrapText(false)
            ->setCellAlignment(CellAlignment::LEFT)
            ->setBorder($border)
            ->setBackgroundColor(Color::rgb(173, 216, 230))
            ->build();

        $style_number_sec = (new StyleBuilder())
            ->setFontName('Cambria')
            ->setFormat('0.00000000')
            ->setFontBold()
            ->setFontSize(9)
            ->setFontColor(Color::BLACK)
            ->setShouldWrapText(false)
            ->setCellAlignment(CellAlignment::RIGHT)
            ->setBorder($border)
            ->setBackgroundColor(Color::rgb(173, 216, 230))
            ->build();

        $style_cabecera_ter = (new StyleBuilder())
            ->setFontName('Cambria')
            ->setFontBold()
            ->setFontSize(9)
            ->setFontColor(Color::BLACK)
            ->setShouldWrapText(false)
            ->setCellAlignment(CellAlignment::LEFT)
            ->setBorder($border)
            ->setBackgroundColor(Color::rgb(59, 196, 250))
            ->build();

        $style_number_ter = (new StyleBuilder())
            ->setFontName('Cambria')
            ->setFormat('0.00000000')
            ->setFontBold()
            ->setFontSize(9)
            ->setFontColor(Color::BLACK)
            ->setShouldWrapText(false)
            ->setCellAlignment(CellAlignment::RIGHT)
            ->setBorder($border)
            ->setBackgroundColor(Color::rgb(59, 196, 250))
            ->build();

        $newSheet1 = $writer->getCurrentSheet();
        $newSheet1->setName('SF');
        $letra = "";
        switch (count($listaperiodo)) {
            case 1:
                $letra = "B";
                break;
            case 2:
                $letra = "C";
                break;
            case 3:
                $letra = "D";
                break;
            case 4:
                $letra = "E";
                break;
            case 5:
                $letra = "F";
                break;
            case 6:
                $letra = "G";
                break;
            case 7:
                $letra = "H";
                break;
            case 8:
                $letra = "I";
                break;
            case 9:
                $letra = "J";
                break;
            case 10:
                $letra = "K";
                break;
            case 11:
                $letra = "L";
                break;
            case 12:
                $letra = "M";
                break;
        }

        $contador = 0;

        foreach ($listacuentacontable as $cuentacontable) {
            //$contador = $cuentacontable['INDICADOR'];
            switch ($cuentacontable['IND_CAB']) {
                case 'A':
                    $contador = $contador + 1;
                    $mergeRanges = array('A' . $contador . ':' . $letra . $contador);
                    $cells = array(
                        WriterEntityFactory::createCell($cuentacontable['TITULO'])
                    );
                    $singleRow = WriterEntityFactory::createRow($cells, $style_cabecera);
                    break;
                case 'B':
                    $contador = $contador + 1;
                    $cells = array(
                        WriterEntityFactory::createCell($cuentacontable['TITULO'])
                    );
                    foreach ($listaperiodo as $periodo) {
                        array_push($cells, WriterEntityFactory::createCell($periodo->TXT_NOMBRE . ' / ' . $periodo->COD_ANIO));
                    }
                    $singleRow = WriterEntityFactory::createRow($cells, $style_cabecera_pr);
                    break;
                case 'C':
                    $contador = $contador + 1;
                    array_push($mergeRanges, 'A' . $contador . ':' . $letra . $contador);
                    $cells = array(
                        WriterEntityFactory::createCell($cuentacontable['TITULO'])
                    );
                    $singleRow = WriterEntityFactory::createRow($cells, $style_cabecera_sec);
                    break;
                case 'D':
                    $contador = $contador + 1;
                    $cells = array(
                        WriterEntityFactory::createCell($cuentacontable['TITULO'])
                    );
                    foreach ($listaperiodo as $periodo) {
                        array_push($cells, WriterEntityFactory::createCell($cuentacontable[$periodo->COD_PERIODO], $style_number_ter));
                    }
                    $singleRow = WriterEntityFactory::createRow($cells, $style_cabecera_ter);
                    break;
                case 'E':
                    $contador = $contador + 1;
                    $cells = array(
                        WriterEntityFactory::createCell($cuentacontable['TITULO'], $style_general)
                    );
                    foreach ($listaperiodo as $periodo) {
                        array_push($cells, WriterEntityFactory::createCell($cuentacontable[$periodo->COD_PERIODO], $style_number));
                    }
                    $singleRow = WriterEntityFactory::createRow($cells);
                    break;
                case 'F':
                    $contador = $contador + 1;
                    $cells = array(
                        WriterEntityFactory::createCell($cuentacontable['TITULO'], $style_cabecera_sec)
                    );
                    foreach ($listaperiodo as $periodo) {
                        array_push($cells, WriterEntityFactory::createCell($cuentacontable[$periodo->COD_PERIODO], $style_number_sec));
                    }
                    $singleRow = WriterEntityFactory::createRow($cells);
                    break;
                case 'G':
                    $contador = $contador + 1;
                    $cells = array(
                        WriterEntityFactory::createCell($cuentacontable['TITULO'], $style_cabecera_pr)
                    );
                    foreach ($listaperiodo as $periodo) {
                        array_push($cells, WriterEntityFactory::createCell($cuentacontable[$periodo->COD_PERIODO], $style_number_pr));
                    }
                    $singleRow = WriterEntityFactory::createRow($cells);
                    break;
            }
            $writer->addRow($singleRow);
        }

        $newSheet1->setMergeRanges($mergeRanges);

        $writer->close();

    }

    public function llenarexcelestadosituacion($path, $listaperiodo, $listacuentacontable, $listacuentacontabledetalle)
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
            ->setBackgroundColor(Color::rgb(29, 58, 109))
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
            ->setFormat('0.00000000')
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

        $style_cabecera_pr = (new StyleBuilder())
            ->setFontName('Cambria')
            ->setFontBold()
            ->setFontSize(9)
            ->setFontColor(Color::BLACK)
            ->setShouldWrapText(false)
            ->setCellAlignment(CellAlignment::LEFT)
            ->setBorder($border)
            ->setBackgroundColor(Color::rgb(95, 153, 245))
            ->build();

        $style_number_pr = (new StyleBuilder())
            ->setFontName('Cambria')
            ->setFormat('0.00000000')
            ->setFontBold()
            ->setFontSize(9)
            ->setFontColor(Color::BLACK)
            ->setShouldWrapText(false)
            ->setCellAlignment(CellAlignment::RIGHT)
            ->setBorder($border)
            ->setBackgroundColor(Color::rgb(95, 153, 245))
            ->build();

        $style_cabecera_sec = (new StyleBuilder())
            ->setFontName('Cambria')
            ->setFontBold()
            ->setFontSize(9)
            ->setFontColor(Color::BLACK)
            ->setShouldWrapText(false)
            ->setCellAlignment(CellAlignment::LEFT)
            ->setBorder($border)
            ->setBackgroundColor(Color::rgb(173, 216, 230))
            ->build();

        $style_number_sec = (new StyleBuilder())
            ->setFontName('Cambria')
            ->setFormat('0.00000000')
            ->setFontBold()
            ->setFontSize(9)
            ->setFontColor(Color::BLACK)
            ->setShouldWrapText(false)
            ->setCellAlignment(CellAlignment::RIGHT)
            ->setBorder($border)
            ->setBackgroundColor(Color::rgb(173, 216, 230))
            ->build();

        $style_cabecera_ter = (new StyleBuilder())
            ->setFontName('Cambria')
            ->setFontBold()
            ->setFontSize(9)
            ->setFontColor(Color::BLACK)
            ->setShouldWrapText(false)
            ->setCellAlignment(CellAlignment::LEFT)
            ->setBorder($border)
            ->setBackgroundColor(Color::rgb(59, 196, 250))
            ->build();

        $style_number_ter = (new StyleBuilder())
            ->setFontName('Cambria')
            ->setFormat('0.00000000')
            ->setFontBold()
            ->setFontSize(9)
            ->setFontColor(Color::BLACK)
            ->setShouldWrapText(false)
            ->setCellAlignment(CellAlignment::RIGHT)
            ->setBorder($border)
            ->setBackgroundColor(Color::rgb(59, 196, 250))
            ->build();

        $newSheet1 = $writer->getCurrentSheet();
        $newSheet1->setName('SF');
        $letra = "";
        switch (count($listaperiodo)) {
            case 1:
                $letra = "B";
                break;
            case 2:
                $letra = "C";
                break;
            case 3:
                $letra = "D";
                break;
            case 4:
                $letra = "E";
                break;
            case 5:
                $letra = "F";
                break;
            case 6:
                $letra = "G";
                break;
            case 7:
                $letra = "H";
                break;
            case 8:
                $letra = "I";
                break;
            case 9:
                $letra = "J";
                break;
            case 10:
                $letra = "K";
                break;
            case 11:
                $letra = "L";
                break;
            case 12:
                $letra = "M";
                break;
        }

        $contador = 0;
        foreach ($listacuentacontable as $cuentacontable) {
            switch ($cuentacontable['IND_CAB']) {
                case 'A':
                    $contador = $contador + 1;
                    $mergeRanges = array('A' . $contador . ':' . $letra . $contador);
                    $cells = array(
                        WriterEntityFactory::createCell($cuentacontable['TITULO'])
                    );
                    $singleRow = WriterEntityFactory::createRow($cells, $style_cabecera);
                    $writer->addRow($singleRow);
                    break;
                case 'B':
                    $contador = $contador + 1;
                    $cells = array(
                        WriterEntityFactory::createCell($cuentacontable['TITULO'])
                    );
                    foreach ($listaperiodo as $periodo) {
                        array_push($cells, WriterEntityFactory::createCell($periodo->TXT_NOMBRE . ' / ' . $periodo->COD_ANIO));
                    }
                    $singleRow = WriterEntityFactory::createRow($cells, $style_cabecera_pr);
                    $writer->addRow($singleRow);
                    break;
                case 'C':
                    $contador = $contador + 1;
                    array_push($mergeRanges, 'A' . $contador . ':' . $letra . $contador);
                    $cells = array(
                        WriterEntityFactory::createCell($cuentacontable['TITULO'])
                    );
                    $singleRow = WriterEntityFactory::createRow($cells, $style_cabecera_sec);
                    $writer->addRow($singleRow);
                    break;
                case 'D':
                    $contador = $contador + 1;
                    $cells = array(
                        WriterEntityFactory::createCell($cuentacontable['TITULO'], $style_general)
                    );
                    foreach ($listaperiodo as $periodo) {
                        array_push($cells, WriterEntityFactory::createCell($cuentacontable[$periodo->COD_PERIODO], $style_number));
                    }
                    $singleRow = WriterEntityFactory::createRow($cells);
                    $writer->addRow($singleRow);
                    break;
                case 'F':
                    $contador = $contador + 1;
                    $cells = array(
                        WriterEntityFactory::createCell($cuentacontable['TITULO'], $style_cabecera_sec)
                    );
                    foreach ($listaperiodo as $periodo) {
                        array_push($cells, WriterEntityFactory::createCell($cuentacontable[$periodo->COD_PERIODO], $style_number_sec));
                    }
                    $singleRow = WriterEntityFactory::createRow($cells);
                    $writer->addRow($singleRow);
                    break;
                case 'G':
                case 'H':
                    $contador = $contador + 1;
                    $cells = array(
                        WriterEntityFactory::createCell($cuentacontable['TITULO'], $style_cabecera_pr)
                    );
                    foreach ($listaperiodo as $periodo) {
                        array_push($cells, WriterEntityFactory::createCell($cuentacontable[$periodo->COD_PERIODO], $style_number_pr));
                    }
                    $singleRow = WriterEntityFactory::createRow($cells);
                    $writer->addRow($singleRow);
                    break;
            }
        }

        $newSheet1->setMergeRanges($mergeRanges);

        $newSheet2 = $writer->addNewSheetAndMakeItCurrent();
        $newSheet2->setName('A SF');

        $contador = 0;
        foreach ($listacuentacontabledetalle as $cuentacontable) {
            switch ($cuentacontable['IND_CAB']) {
                case 'A':
                    $contador = $contador + 1;
                    $mergeRanges = array('A' . $contador . ':' . $letra . $contador);
                    $cells = array(
                        WriterEntityFactory::createCell($cuentacontable['TITULO'])
                    );
                    $singleRow = WriterEntityFactory::createRow($cells, $style_cabecera);
                    $writer->addRow($singleRow);
                    break;
                case 'B':
                    $contador = $contador + 1;
                    $cells = array(
                        WriterEntityFactory::createCell($cuentacontable['TITULO'])
                    );
                    foreach ($listaperiodo as $periodo) {
                        array_push($cells, WriterEntityFactory::createCell($periodo->TXT_NOMBRE . ' / ' . $periodo->COD_ANIO));
                    }
                    $singleRow = WriterEntityFactory::createRow($cells, $style_cabecera_pr);
                    $writer->addRow($singleRow);
                    break;
                case 'C':
                    $contador = $contador + 1;
                    array_push($mergeRanges, 'A' . $contador . ':' . $letra . $contador);
                    $cells = array(
                        WriterEntityFactory::createCell($cuentacontable['TITULO'])
                    );
                    $singleRow = WriterEntityFactory::createRow($cells, $style_cabecera_sec);
                    $writer->addRow($singleRow);
                    break;
                case 'D':
                    $contador = $contador + 1;
                    $cells = array(
                        WriterEntityFactory::createCell($cuentacontable['TITULO'])
                    );
                    foreach ($listaperiodo as $periodo) {
                        array_push($cells, WriterEntityFactory::createCell($cuentacontable[$periodo->COD_PERIODO], $style_number_ter));
                    }
                    $singleRow = WriterEntityFactory::createRow($cells, $style_cabecera_ter);
                    $writer->addRow($singleRow);
                    break;
                case 'E':
                    $contador = $contador + 1;
                    $cells = array(
                        WriterEntityFactory::createCell($cuentacontable['TITULO'], $style_general)
                    );
                    foreach ($listaperiodo as $periodo) {
                        array_push($cells, WriterEntityFactory::createCell($cuentacontable[$periodo->COD_PERIODO], $style_number));
                    }
                    $singleRow = WriterEntityFactory::createRow($cells);
                    $writer->addRow($singleRow);
                    break;
                case 'F':
                    $contador = $contador + 1;
                    $cells = array(
                        WriterEntityFactory::createCell($cuentacontable['TITULO'], $style_cabecera_sec)
                    );
                    foreach ($listaperiodo as $periodo) {
                        array_push($cells, WriterEntityFactory::createCell($cuentacontable[$periodo->COD_PERIODO], $style_number_sec));
                    }
                    $singleRow = WriterEntityFactory::createRow($cells);
                    $writer->addRow($singleRow);
                    break;
                case 'G':
                case 'H':
                    $contador = $contador + 1;
                    $cells = array(
                        WriterEntityFactory::createCell($cuentacontable['TITULO'], $style_cabecera_pr)
                    );
                    foreach ($listaperiodo as $periodo) {
                        array_push($cells, WriterEntityFactory::createCell($cuentacontable[$periodo->COD_PERIODO], $style_number_pr));
                    }
                    $singleRow = WriterEntityFactory::createRow($cells);
                    $writer->addRow($singleRow);
                    break;
            }
        }

        $newSheet2->setMergeRanges($mergeRanges);

        $writer->close();

    }

    public function llenarexcelestadoresultado($path, $listaperiodo, $listacuentacontable, $listacuentacontabledetalle)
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
            ->setBackgroundColor(Color::rgb(29, 58, 109))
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
            ->setFormat('0.00000000')
            ->setFontSize(8)
            ->setFontColor(Color::BLACK)
            ->setShouldWrapText(false)
            ->setCellAlignment(CellAlignment::RIGHT)
            ->setBorder($border)
            ->build();

        $style_cabecera_pr = (new StyleBuilder())
            ->setFontName('Cambria')
            ->setFontBold()
            ->setFontSize(9)
            ->setFontColor(Color::BLACK)
            ->setShouldWrapText(false)
            ->setCellAlignment(CellAlignment::LEFT)
            ->setBorder($border)
            ->setBackgroundColor(Color::rgb(95, 153, 245))
            ->build();

        $style_number_pr = (new StyleBuilder())
            ->setFontName('Cambria')
            ->setFormat('0.00000000')
            ->setFontBold()
            ->setFontSize(9)
            ->setFontColor(Color::BLACK)
            ->setShouldWrapText(false)
            ->setCellAlignment(CellAlignment::RIGHT)
            ->setBorder($border)
            ->setBackgroundColor(Color::rgb(95, 153, 245))
            ->build();

        $style_cabecera_sec = (new StyleBuilder())
            ->setFontName('Cambria')
            ->setFontBold()
            ->setFontSize(9)
            ->setFontColor(Color::BLACK)
            ->setShouldWrapText(false)
            ->setCellAlignment(CellAlignment::LEFT)
            ->setBorder($border)
            ->setBackgroundColor(Color::rgb(173, 216, 230))
            ->build();

        $style_number_sec = (new StyleBuilder())
            ->setFontName('Cambria')
            ->setFormat('0.00000000')
            ->setFontBold()
            ->setFontSize(9)
            ->setFontColor(Color::BLACK)
            ->setShouldWrapText(false)
            ->setCellAlignment(CellAlignment::RIGHT)
            ->setBorder($border)
            ->setBackgroundColor(Color::rgb(173, 216, 230))
            ->build();

        $style_cabecera_ter = (new StyleBuilder())
            ->setFontName('Cambria')
            ->setFontBold()
            ->setFontSize(9)
            ->setFontColor(Color::BLACK)
            ->setShouldWrapText(false)
            ->setCellAlignment(CellAlignment::LEFT)
            ->setBorder($border)
            ->setBackgroundColor(Color::rgb(59, 196, 250))
            ->build();

        $style_number_ter = (new StyleBuilder())
            ->setFontName('Cambria')
            ->setFormat('0.00000000')
            ->setFontBold()
            ->setFontSize(9)
            ->setFontColor(Color::BLACK)
            ->setShouldWrapText(false)
            ->setCellAlignment(CellAlignment::RIGHT)
            ->setBorder($border)
            ->setBackgroundColor(Color::rgb(59, 196, 250))
            ->build();

        $newSheet1 = $writer->getCurrentSheet();
        $newSheet1->setName('GyP');
        $letra = "";
        switch (count($listaperiodo) + 2) {
            case 1:
                $letra = "B";
                break;
            case 2:
                $letra = "C";
                break;
            case 3:
                $letra = "D";
                break;
            case 4:
                $letra = "E";
                break;
            case 5:
                $letra = "F";
                break;
            case 6:
                $letra = "G";
                break;
            case 7:
                $letra = "H";
                break;
            case 8:
                $letra = "I";
                break;
            case 9:
                $letra = "J";
                break;
            case 10:
                $letra = "K";
                break;
            case 11:
                $letra = "L";
                break;
            case 12:
                $letra = "M";
                break;
        }

        foreach ($listacuentacontable as $cuentacontable) {
            $contador = $cuentacontable['INDICADOR'];
            switch ($cuentacontable['IND_CAB']) {
                case 'A':
                    $mergeRanges = array('A1:' . $letra . '1');
                    $cells = array(
                        WriterEntityFactory::createCell($cuentacontable['TITULO'])
                    );
                    $singleRow = WriterEntityFactory::createRow($cells, $style_cabecera);

                    $writer->addRow($singleRow);

                    $contador = $contador + 1;

                    $cells = array(
                        WriterEntityFactory::createCell("")
                    );
                    foreach ($listaperiodo as $periodo) {
                        array_push($cells, WriterEntityFactory::createCell($periodo->TXT_NOMBRE . ' / ' . $periodo->COD_ANIO));
                    }
                    array_push($cells, WriterEntityFactory::createCell("ACUMULADO IMPORTE"));
                    array_push($cells, WriterEntityFactory::createCell("ACUMULADO PORCENTAJE"));
                    $singleRow = WriterEntityFactory::createRow($cells, $style_cabecera_pr);
                    break;
                case 'B':
                    $contador = $contador + 1;
                    $cells = array(
                        WriterEntityFactory::createCell($cuentacontable['TITULO'], $style_general)
                    );
                    foreach ($listaperiodo as $periodo) {
                        array_push($cells, WriterEntityFactory::createCell($cuentacontable[$periodo->COD_PERIODO], $style_number));
                    }
                    array_push($cells, WriterEntityFactory::createCell($cuentacontable['ACUMULADO'], $style_number));
                    array_push($cells, WriterEntityFactory::createCell($cuentacontable['ACUMULADOP'], $style_number));
                    $singleRow = WriterEntityFactory::createRow($cells);
                    break;
                case 'G':
                    $contador = $contador + 1;
                    $cells = array(
                        WriterEntityFactory::createCell($cuentacontable['TITULO'], $style_cabecera_pr)
                    );
                    foreach ($listaperiodo as $periodo) {
                        array_push($cells, WriterEntityFactory::createCell($cuentacontable[$periodo->COD_PERIODO], $style_number_pr));
                    }
                    array_push($cells, WriterEntityFactory::createCell($cuentacontable['ACUMULADO'], $style_number_pr));
                    array_push($cells, WriterEntityFactory::createCell($cuentacontable['ACUMULADOP'], $style_number_pr));
                    $singleRow = WriterEntityFactory::createRow($cells);
                    break;
            }
            $writer->addRow($singleRow);
        }

        $newSheet1->setMergeRanges($mergeRanges);

        $newSheet2 = $writer->addNewSheetAndMakeItCurrent();
        $newSheet2->setName('A GyP');

        switch (count($listaperiodo) + 1) {
            case 1:
                $letra = "B";
                break;
            case 2:
                $letra = "C";
                break;
            case 3:
                $letra = "D";
                break;
            case 4:
                $letra = "E";
                break;
            case 5:
                $letra = "F";
                break;
            case 6:
                $letra = "G";
                break;
            case 7:
                $letra = "H";
                break;
            case 8:
                $letra = "I";
                break;
            case 9:
                $letra = "J";
                break;
            case 10:
                $letra = "K";
                break;
            case 11:
                $letra = "L";
                break;
            case 12:
                $letra = "M";
                break;
        }

        foreach ($listacuentacontabledetalle as $cuentacontable) {
            $contador = $cuentacontable['INDICADOR'];
            switch ($cuentacontable['IND_CAB']) {
                case 'A':
                    $mergeRanges = array('A1:' . $letra . '1');
                    $cells = array(
                        WriterEntityFactory::createCell($cuentacontable['TITULO'])
                    );
                    $singleRow = WriterEntityFactory::createRow($cells, $style_cabecera);
                    break;
                case 'B':
                    $cells = array(
                        WriterEntityFactory::createCell($cuentacontable['TITULO'])
                    );
                    foreach ($listaperiodo as $periodo) {
                        array_push($cells, WriterEntityFactory::createCell($periodo->TXT_NOMBRE . ' / ' . $periodo->COD_ANIO));
                    }
                    array_push($cells, WriterEntityFactory::createCell("ACUMULADO IMPORTE"));
                    $singleRow = WriterEntityFactory::createRow($cells, $style_cabecera_pr);
                    break;
                case 'C':
                    $cells = array(
                        WriterEntityFactory::createCell($cuentacontable['TITULO'], $style_general)
                    );
                    foreach ($listaperiodo as $periodo) {
                        array_push($cells, WriterEntityFactory::createCell($cuentacontable[$periodo->COD_PERIODO], $style_number));
                    }
                    array_push($cells, WriterEntityFactory::createCell($cuentacontable['ACUMULADO'], $style_number));
                    $singleRow = WriterEntityFactory::createRow($cells);
                    break;
                case 'G':
                    $cells = array(
                        WriterEntityFactory::createCell($cuentacontable['TITULO'], $style_cabecera_pr)
                    );
                    foreach ($listaperiodo as $periodo) {
                        array_push($cells, WriterEntityFactory::createCell($cuentacontable[$periodo->COD_PERIODO], $style_number_pr));
                    }
                    array_push($cells, WriterEntityFactory::createCell($cuentacontable['ACUMULADO'], $style_number_pr));
                    $singleRow = WriterEntityFactory::createRow($cells);
                    break;
            }
            $writer->addRow($singleRow);
        }

        $newSheet2->setMergeRanges($mergeRanges);

        $writer->close();

    }

    public function actionAjaxComboPeriodoAnioEmpresa(Request $request)
    {
        $anio = $request['anio'];
        $combo_periodo = $this->gn_combo_periodo_xanio_xempresa($anio, Session::get('empresas_meta')->COD_EMPR, '', 'Seleccione periodo');
        $sel_periodo = '';
        $funcion = $this;

        return View::make('general/combo/cperiodotitulo',
            [

                'combo_periodo' => $combo_periodo,
                'sel_periodo' => $sel_periodo,
                'ajax' => true,
            ]);
    }


    public function actionAjaxComboCuentasAnioEmpresa(Request $request)
    {

        $anio = $request['anio'];
        $array_cuenta = $this->pc_array_nro_cuentas_nombre_xnivel(Session::get('empresas_meta')->COD_EMPR, 2, $anio);
        $combo_cuenta = $this->gn_generacion_combo_array('Seleccione cuenta contable', '', $array_cuenta);
        $funcion = $this;

        return View::make('general/combo/ccuentastitulo',
            [
                'combo_cuenta' => $combo_cuenta,
                'ajax' => true,
            ]);
    }


    public function actionResutadoFuncionExcel(Request $request)
    {

        /*
        set_time_limit(0);

        $anio = $request['anio'];
        $periodo_inicio_id = $request['periodo_inicio_id'];
        $periodo_fin_id = $request['periodo_fin_id'];
        $idopcion = $request['idopcion'];


        $periodoinicio = CONPeriodo::where('COD_PERIODO', '=', $periodo_inicio_id)->first();
        $periodofin = CONPeriodo::where('COD_PERIODO', '=', $periodo_fin_id)->first();

        $periodo_array = CONPeriodo::where('COD_ANIO', '=', $anio)
            ->where('COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
            ->where('CON.PERIODO.COD_MES', '>=', $periodoinicio->COD_MES)
            ->where('CON.PERIODO.COD_MES', '<=', $periodofin->COD_MES)
            ->pluck('COD_PERIODO')->toArray();


        $suma = WEBAsiento::join('WEB.asientomovimientos', 'WEB.asientomovimientos.COD_ASIENTO', '=', 'WEB.asientos.COD_ASIENTO')
            ->join('CON.PERIODO', 'CON.PERIODO.COD_PERIODO', '=', 'WEB.asientos.COD_PERIODO')
            ->where('WEB.asientos.COD_CATEGORIA_ESTADO_ASIENTO', '=', 'IACHTE0000000025')
            ->where('WEB.asientos.COD_ESTADO', '=', '1')
            ->where('WEB.asientomovimientos.COD_ESTADO ', '=', '1')
            ->where('WEB.asientos.COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
            ->whereIn('CON.PERIODO.COD_PERIODO', $periodo_array);


        $array_cuenta = $suma->select('TXT_CUENTA_CONTABLE')->distinct()->pluck('TXT_CUENTA_CONTABLE')->toArray();

        $listacuentacontable = $this->pc_lista_cuentas_contable_funcion_detallado_array_cuenta(Session::get('empresas_meta')->COD_EMPR, $anio, $array_cuenta);


        $funcion = $this;


        $titulo = 'RESULTADO-FUNCION-' . Session::get('empresas_meta')->NOM_EMPR;

        Excel::create($titulo, function ($excel) use ($listacuentacontable, $funcion, $anio, $array_cuenta, $periodo_array) {
            $excel->sheet('resultadofuncion', function ($sheet) use ($listacuentacontable, $funcion, $anio, $array_cuenta, $periodo_array) {
                $sheet->loadView('reporte/excel/listaresultadofuncion')->with('listacuentacontable', $listacuentacontable)
                    ->with('funcion', $funcion)
                    ->with('anio', $anio)
                    ->with('array_cuenta', $array_cuenta)
                    ->with('periodo_array', $periodo_array);
            });
        })->export('xls');
        */

        set_time_limit(0);

        $anio = $request['anio'];
        $periodo_inicio_id = $request['periodo_inicio_id'];
        $periodo_fin_id = $request['periodo_fin_id'];
        $idopcion = $request['idopcion'];
        $reporte = $request['reporte'];

        $periodoinicio = CONPeriodo::where('COD_PERIODO', '=', $periodo_inicio_id)->first();
        $periodofin = CONPeriodo::where('COD_PERIODO', '=', $periodo_fin_id)->first();

        $periodo_array = CONPeriodo::where('COD_ANIO', '=', $anio)
            ->where('COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
            ->where('CON.PERIODO.COD_MES', '>=', $periodoinicio->COD_MES)
            ->where('CON.PERIODO.COD_MES', '<=', $periodofin->COD_MES)
            ->orderBy('COD_PERIODO', 'ASC')
            ->pluck('COD_PERIODO')->toArray();

        $listaperiodos = CONPeriodo::where('COD_ANIO', '=', $anio)
            ->where('COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
            ->where('CON.PERIODO.COD_MES', '>=', $periodoinicio->COD_MES)
            ->where('CON.PERIODO.COD_MES', '<=', $periodofin->COD_MES)
            ->orderBy('COD_PERIODO', 'ASC')
            ->get();

        $periodos = "";
        $contador = 0;

        foreach ($periodo_array as $periodo) {
            if ($contador == 0) {
                $periodos = $periodos . "'" . $periodo . "'";
            } else {
                $periodos = $periodos . ",'" . $periodo . "'";
            }
            $contador++;
        }

        /*
        $listacuentacontable = $this->generar_estado_resultado(Session::get('empresas_meta')->COD_EMPR, $periodos, 'F', '');
        $listacuentacontabledetalle = $this->generar_estado_resultado(Session::get('empresas_meta')->COD_EMPR, $periodos, 'F', 'D');

        $nombre = 'ESTADORESULTADO_FUNCION(' . Session::get('empresas_meta')->NOM_EMPR . ').xlsx';
        $path = storage_path('estadoresultado/funcion/' . $nombre);

        $this->llenarexcelestadoresultado($path, $listaperiodos, $listacuentacontable, $listacuentacontabledetalle);

        if (file_exists($path)) {
            return Response::download($path);
        }*/

        $textoalal = "";
        $ultimo = count($listaperiodos) - 1;

        \Carbon\Carbon::setLocale('es');
        setlocale(LC_TIME, 'es_ES.UTF-8'); // importante para que los meses salgan en español

        foreach ($listaperiodos as $index => $periodoaux) {
            $fecha = $periodoaux->FEC_INICIO; // viene como 2025-01-01
            $texto = \Carbon\Carbon::parse($fecha)->formatLocalized('%d de %B del %Y');
            $fecha2 = $periodoaux->FEC_FIN; // viene como 2025-01-01
            $texto2 = \Carbon\Carbon::parse($fecha2)->formatLocalized('%d de %B del %Y');
            if (0 === $index) {
                $textoalal = $textoalal . "Del " . $texto;
            }
            if ($index === $ultimo) {
                $textoalal = $textoalal . " Al " . $texto2;
            }
        }

        $textoacumulado = "Acumulado " . mb_convert_case(\Carbon\Carbon::parse($fecha2)->formatLocalized('%B %Y'), MB_CASE_TITLE, "UTF-8");

        $textoempresa = Session::get('empresas_meta')->NOM_EMPR;

        $letras = array("A", "B", "C", "D", "E", "F", "G", "H", "I", "J", "K", "L", "M", "N", "O", "P", "Q", "R", "S", "T", "U", "V", "W", "X", "Y", "Z", "AA", "AB", "AC", "AD");

        $listaestado= $this->generar_estado_resultado(Session::get('empresas_meta')->COD_EMPR, $periodos, 'F', '');

        $listaestadodetalle = $this->generar_estado_resultado(Session::get('empresas_meta')->COD_EMPR, $periodos, 'F', 'D');

        $nombre = 'ESTADO_RESULTADOS_FUNCION(' . $textoempresa . ')('. $textoalal . ')';

        Excel::create($nombre, function ($excel) use ($textoempresa, $textoalal, $listaperiodos, $letras, $textoacumulado, $listaestado, $listaestadodetalle) {
            $excel->sheet('EGyP', function ($sheet) use ($textoempresa, $textoalal, $listaperiodos, $letras, $textoacumulado, $listaestado) {
                $sheet->loadView('reporte/excel/contenedorestadoresultados')->with('titulo', $textoempresa)
                    ->with('subtitulo', $textoalal)->with('periodos', $listaperiodos)->with('subtitulo02', $textoacumulado)->with('listacuentacontable', $listaestado);

                $sheet->setStyle([
                    'font' => [
                        'name' => 'Cambria',   // tu fuente
                        'size' => 10,          // tamaño
                    ]
                ]);

                $letramerge = $letras[count($listaperiodos) + 2];

                $sheet->mergeCells('A1:' . $letramerge . '1');
                $sheet->mergeCells('A2:' . $letramerge . '2');
                $sheet->mergeCells('A3:' . $letramerge . '3');
                $sheet->mergeCells('A4:' . $letramerge . '4');
                $sheet->mergeCells('A6:A7');

                $sheet->cell('A1:A4', function ($cell) {
                    $cell->setFont([
                        'bold' => true,
                        'italic' => true
                    ]);
                    $cell->setAlignment('center');
                });

                $letranumerica01 = $letras[1] . ':' . $letras[count($listaperiodos) + 2];

                $sheet->setColumnFormat([
                    $letranumerica01 => '#,##0.00',
                ]);

                foreach ($listaperiodos as $index01 => $periodoaux) {
                    $sheet->mergeCells($letras[$index01 + 1] . '6:' . $letras[$index01 + 1] . '7');
                    $sheet->cell($letras[$index01 + 1] . '6', function ($cell) {
                        $cell->setBorder('thin', 'thin', 'thin', 'thin'); // top bottom only
                        $cell->setFont([
                            'bold' => true
                        ]);
                        $cell->setAlignment('center', 'center'); // horizontal y vertical
                        $cell->setBackground('#D9D9D9'); // gris claro
                    });
                }

                $sheet->mergeCells($letras[count($listaperiodos) + 1] . '6:' . $letras[count($listaperiodos) + 2] . '6');
                $sheet->cell($letras[count($listaperiodos) + 1] . '6', function ($cell) {
                    $cell->setBorder('thin', 'thin', 'thin', 'thin'); // top bottom only
                    $cell->setFont([
                        'bold' => true
                    ]);
                    $cell->setAlignment('center');
                    $cell->setBackground('#D9D9D9'); // gris claro
                });

                $sheet->cell($letras[count($listaperiodos) + 1] . '7', function ($cell) {
                    $cell->setBorder('thin', 'thin', 'thin', 'thin'); // top bottom only
                    $cell->setFont([
                        'bold' => true
                    ]);
                    $cell->setAlignment('center');
                    $cell->setBackground('#D9D9D9'); // gris claro
                });

                $sheet->cell($letras[count($listaperiodos) + 2] . '7', function ($cell) {
                    $cell->setBorder('thin', 'thin', 'thin', 'thin'); // top bottom only
                    $cell->setFont([
                        'bold' => true
                    ]);
                    $cell->setAlignment('center');
                    $cell->setBackground('#D9D9D9'); // gris claro
                });

                $letratitulos01 = "A";

                foreach ($listaestado as $index => $pasivo) {
                    if (in_array($pasivo['IND_CAB'], ['B'], true)) {
                        $sheet->cell($letratitulos01 . ($index + 7), function ($cell) {
                            $cell->setBorder('thin', 'thin', 'thin', 'thin'); // top bottom only
                        });
                        $sheet->cell($letras[count($listaperiodos) + 1] . ($index + 7), function ($cell) {
                            $cell->setBorder('thin', 'thin', 'thin', 'thin'); // top bottom only
                        });

                        $sheet->cell($letras[count($listaperiodos) + 2] . ($index + 7), function ($cell) {
                            $cell->setBorder('thin', 'thin', 'thin', 'thin'); // top bottom only
                        });
                    } else {
                        $sheet->cell($letratitulos01 . ($index + 7), function ($cell) {
                            $cell->setBorder('thin', 'thin', 'thin', 'thin'); // top bottom only
                            $cell->setFont([
                                'bold' => true
                            ]);
                        });
                        $sheet->cell($letras[count($listaperiodos) + 1] . ($index + 7), function ($cell) {
                            $cell->setBorder('thin', 'thin', 'thin', 'thin'); // top bottom only
                            $cell->setFont([
                                'bold' => true
                            ]);
                        });

                        $sheet->cell($letras[count($listaperiodos) + 2] . ($index + 7), function ($cell) {
                            $cell->setBorder('thin', 'thin', 'thin', 'thin'); // top bottom only
                            $cell->setFont([
                                'bold' => true
                            ]);
                        });
                    }
                    if (in_array($pasivo['IND_CAB'], ['G'], true)) {
                        foreach ($listaperiodos as $index01 => $periodoaux) {
                            $sheet->cell($letras[$index01 + 1] . ($index + 7), function ($cell) {
                                $cell->setBorder('thin', 'thin', 'thin', 'thin'); // top bottom only
                                $cell->setFont([
                                    'bold' => true
                                ]);
                            });
                        }
                    } else {
                        foreach ($listaperiodos as $index01 => $periodoaux) {
                            $sheet->cell($letras[$index01 + 1] . ($index + 7), function ($cell) {
                                $cell->setBorder('thin', 'thin', 'thin', 'thin'); // top bottom only
                            });
                        }
                    }

                }

            });

            $excel->sheet('Anexo EGyP', function ($sheet) use ($textoempresa, $textoalal, $listaperiodos, $letras, $textoacumulado, $listaestadodetalle) {
                $sheet->loadView('reporte/excel/contenedorestadoresultadosdetalle')->with('titulo', $textoempresa)
                    ->with('subtitulo', $textoalal)->with('periodos', $listaperiodos)->with('subtitulo02', $textoacumulado)->with('listacuentacontable', $listaestadodetalle);

                $sheet->setStyle([
                    'font' => [
                        'name' => 'Cambria',   // tu fuente
                        'size' => 10,          // tamaño
                    ]
                ]);

                $letramerge = $letras[count($listaperiodos) + 1];

                $sheet->mergeCells('A1:' . $letramerge . '1');
                $sheet->mergeCells('A2:' . $letramerge . '2');
                $sheet->mergeCells('A3:' . $letramerge . '3');
                $sheet->mergeCells('A4:' . $letramerge . '4');

                $sheet->cell('A1:A4', function ($cell) {
                    $cell->setFont([
                        'bold' => true,
                        'italic' => true
                    ]);
                    $cell->setAlignment('center');
                });

                $letranumerica01 = $letras[1] . ':' . $letras[count($listaperiodos) + 1];

                $sheet->setColumnFormat([
                    $letranumerica01 => '#,##0.00',
                ]);

            });

        })->export('xlsx');

    }

    public function actionSituacionFinancieraOperativoExcel(Request $request)
    {
        set_time_limit(0);

        $anio = $request['anio'];
        $periodo_inicio_id = $request['periodo_inicio_id'];
        $periodo_fin_id = $request['periodo_fin_id'];
        $idopcion = $request['idopcion'];
        $reporte = $request['reporte'];

        $periodoinicio = CONPeriodo::where('COD_PERIODO', '=', $periodo_inicio_id)->first();
        $periodofin = CONPeriodo::where('COD_PERIODO', '=', $periodo_fin_id)->first();

        $periodo_array = CONPeriodo::where('COD_ANIO', '=', $anio)
            ->where('COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
            ->where('CON.PERIODO.COD_MES', '>=', $periodoinicio->COD_MES)
            ->where('CON.PERIODO.COD_MES', '<=', $periodofin->COD_MES)
            ->orderBy('COD_PERIODO', 'ASC')
            ->pluck('COD_PERIODO')->toArray();

        $listaperiodos = CONPeriodo::where('COD_ANIO', '=', $anio)
            ->where('COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
            ->where('CON.PERIODO.COD_MES', '>=', $periodoinicio->COD_MES)
            ->where('CON.PERIODO.COD_MES', '<=', $periodofin->COD_MES)
            ->orderBy('COD_PERIODO', 'ASC')
            ->get();

        $periodos = "";
        $contador = 0;

        foreach ($periodo_array as $periodo) {
            if ($contador == 0) {
                $periodos = $periodos . "'" . $periodo . "'";
            } else {
                $periodos = $periodos . ",'" . $periodo . "'";
            }
            $contador++;
        }

        $funcion = $this;

        $lista = $this->generar_estado_situacion_financiera_operativo(Session::get('empresas_meta')->COD_EMPR, $periodos, '');
        $listacuentacontable = $lista;
        $listacuentacontabledetalle = $lista;

        $nombre = 'SITUACION_FINANCIERA_OPERATIVO(' . Session::get('empresas_meta')->NOM_EMPR . ').xlsx';
        $path = storage_path('estadosituacionfinanciera/' . $nombre);

        $this->llenarexcelestadosituacion($path, $listaperiodos, $listacuentacontable, $listacuentacontabledetalle);

        if (file_exists($path)) {
            return Response::download($path);
        }

    }

    public function actionSituacionFinancieraExcel(Request $request)
    {
        set_time_limit(0);

        $anio = $request['anio'];
        $periodo_inicio_id = $request['periodo_inicio_id'];
        $periodo_fin_id = $request['periodo_fin_id'];
        $idopcion = $request['idopcion'];
        $reporte = $request['reporte'];

        //dd($reporte);

        $periodoinicio = CONPeriodo::where('COD_PERIODO', '=', $periodo_inicio_id)->first();
        $periodofin = CONPeriodo::where('COD_PERIODO', '=', $periodo_fin_id)->first();

        $periodo_array = CONPeriodo::where('COD_ANIO', '=', $anio)
            ->where('COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
            ->where('CON.PERIODO.COD_MES', '>=', $periodoinicio->COD_MES)
            ->where('CON.PERIODO.COD_MES', '<=', $periodofin->COD_MES)
            ->orderBy('COD_PERIODO', 'ASC')
            ->pluck('COD_PERIODO')->toArray();

        $listaperiodos = CONPeriodo::where('COD_ANIO', '=', $anio)
            ->where('COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
            ->where('CON.PERIODO.COD_MES', '>=', $periodoinicio->COD_MES)
            ->where('CON.PERIODO.COD_MES', '<=', $periodofin->COD_MES)
            ->orderBy('COD_PERIODO', 'ASC')
            ->get();

        $periodos = "";
        $contador = 0;

        foreach ($periodo_array as $periodo) {
            if ($contador == 0) {
                $periodos = $periodos . "'" . $periodo . "'";
            } else {
                $periodos = $periodos . ",'" . $periodo . "'";
            }
            $contador++;
        }

        $textoalal = "";
        $ultimo = count($listaperiodos) - 1;

        \Carbon\Carbon::setLocale('es');
        setlocale(LC_TIME, 'es_ES.UTF-8'); // importante para que los meses salgan en español

        foreach ($listaperiodos as $index => $periodoaux) {
            $fecha = $periodoaux->FEC_INICIO; // viene como 2025-01-01
            $texto = \Carbon\Carbon::parse($fecha)->formatLocalized('%d de %B del %Y');
            $fecha2 = $periodoaux->FEC_FIN; // viene como 2025-01-01
            $texto2 = \Carbon\Carbon::parse($fecha2)->formatLocalized('%d de %B del %Y');
            if (0 === $index) {
                $textoalal = $textoalal . "Del " . $texto;
            }
            if ($index === $ultimo) {
                $textoalal = $textoalal . " Al " . $texto2;
            }
        }

        $textoacumulado = "Acumulado " . mb_convert_case(\Carbon\Carbon::parse($fecha2)->formatLocalized('%B %Y'), MB_CASE_TITLE, "UTF-8");

        $textoempresa = Session::get('empresas_meta')->NOM_EMPR;

        $letras = array("A", "B", "C", "D", "E", "F", "G", "H", "I", "J", "K", "L", "M", "N", "O", "P", "Q", "R", "S", "T", "U", "V", "W", "X", "Y", "Z", "AA", "AB", "AC", "AD");

        $lista = $this->generar_estado_situacion_financiera(Session::get('empresas_meta')->COD_EMPR, $periodos, '');
        $listacuentacontable = $lista;

        $listaestado = $this->generar_estado_resultado(Session::get('empresas_meta')->COD_EMPR, $periodos, 'F', '');

        $listaestadodetalle = $this->generar_estado_resultado(Session::get('empresas_meta')->COD_EMPR, $periodos, 'F', 'D');

        $listaestador = $this->generar_estado_resultado(Session::get('empresas_meta')->COD_EMPR, $periodos, 'N', '');

        $listaestadodetaller = $this->generar_estado_resultado(Session::get('empresas_meta')->COD_EMPR, $periodos, 'N', 'D');

        $activos = array();
        $pasivos = array();
        $activosaux = array();
        $pasivosaux = array();
        $listacuentacontablefinal = array();
        $currentD = null;

        //dd(array_slice($listacuentacontable, -50, 50, true));

        foreach ($listacuentacontable as $index => $cuentacontable) {
            // Validar el anterior IND_CAB: si venimos de 'E' y ahora pasamos a 'D', 'F', 'G', 'H',
            // se emite el subtotal de la sección 'E' que acaba de terminar, usando $currentD
            if ($index > 0 && $listacuentacontable[$index - 1]['IND_CAB'] === 'E' && in_array($cuentacontable['IND_CAB'], ['D', 'F', 'G', 'H'], true)) {
                if ($currentD) {
                    $ultimoD = $currentD;
                    $ultimoD['TITULO'] = "";
                    $ultimoD['IND_CAB'] = "F";

                    $aux = array("INDICADOR" => "0.0000000000000000",
                        "IND_CAB" => "D",
                        "TITULO" => "");
                    foreach ($listaperiodos as $periodoaux) {
                        $aux[$periodoaux->COD_PERIODO] = "0";
                    }

                    // Guardarlo en tu lista final
                    $listacuentacontablefinal[] = $ultimoD;
                    $listacuentacontablefinal[] = $aux;
                }
            }

            if ($cuentacontable['IND_CAB'] === 'D') {
                $currentD = $cuentacontable;
            }

            if (in_array($cuentacontable['IND_CAB'], ['F', 'G', 'H'], true)) {
                $aux = array("INDICADOR" => "0.0000000000000000",
                    "IND_CAB" => "D",
                    "TITULO" => "");
                foreach ($listaperiodos as $periodoaux) {
                    $aux[$periodoaux->COD_PERIODO] = "0";
                }
                $listacuentacontablefinal[] = $aux;
            }

            $listacuentacontablefinal[] = $cuentacontable;

            if (in_array($cuentacontable['IND_CAB'], ['F', 'G', 'H'], true)) {
                $aux = array("INDICADOR" => "0.0000000000000000",
                    "IND_CAB" => "D",
                    "TITULO" => "");
                foreach ($listaperiodos as $periodoaux) {
                    $aux[$periodoaux->COD_PERIODO] = "0";
                }
                $listacuentacontablefinal[] = $aux;
            }

            $cuentacontable_consolidado = $cuentacontable;
            $indicator_val = (float)$cuentacontable_consolidado['INDICADOR'];
            if ($indicator_val == 3.10591 && $cuentacontable_consolidado['IND_CAB'] === 'D') {
                $cuentacontable_consolidado['IND_CAB'] = 'E';
            } elseif ($indicator_val > 3.10591 && strpos((string)$cuentacontable_consolidado['INDICADOR'], '3.1059') === 0 && $cuentacontable_consolidado['IND_CAB'] === 'E') {
                $cuentacontable_consolidado['IND_CAB'] = 'D';
            }

            if (in_array($cuentacontable_consolidado['IND_CAB'], ['B', 'C', 'D', 'F', 'G', 'H'], true)) {
                if ($cuentacontable_consolidado['INDICADOR'] >= 1.0 and $cuentacontable_consolidado['INDICADOR'] < 2.0) {
                    $activosaux[] = $cuentacontable_consolidado;
                } else {
                    $pasivosaux[] = $cuentacontable_consolidado;
                }
            }
        }

        if (count($activosaux) > count($pasivosaux)) {
            $activos = $activosaux;
            foreach ($pasivosaux as $pasivoaux) {
                if ($pasivoaux['INDICADOR'] >= 3.0 and $pasivoaux['IND_CAB'] === "B") {
                    for ($i = 0; $i < count($activosaux) - count($pasivosaux); $i++) {
                        $aux = array("INDICADOR" => "0.0000000000000000",
                            "IND_CAB" => "",
                            "TITULO" => "");
                        foreach ($listaperiodos as $periodoaux) {
                            $aux[$periodoaux->COD_PERIODO] = "0";
                        }
                        $pasivos[] = $aux;
                    }
                    $pasivos[] = $pasivoaux;
                } else {
                    $pasivos[] = $pasivoaux;
                }
            }
        } else {
            $pasivos = $pasivosaux;
            foreach ($activosaux as $activoaux) {
                if ($activoaux['INDICADOR'] >= 1.2 and $activoaux['IND_CAB'] === "C") {
                    for ($i = 0; $i < count($pasivosaux) - count($activosaux); $i++) {
                        $aux = array("INDICADOR" => "0.0000000000000000",
                            "IND_CAB" => "",
                            "TITULO" => "");
                        foreach ($listaperiodos as $periodoaux) {
                            $aux[$periodoaux->COD_PERIODO] = "0";
                        }
                        $activos[] = $aux;
                    }
                    $activos[] = $activoaux;
                } else {
                    $activos[] = $activoaux;
                }
            }
        }

        $nombre = 'SITUACION_FINANCIERA(' . $textoempresa . ')(' . $textoalal . ')';

        Excel::create($nombre, function ($excel) use ($textoempresa, $textoalal, $listaperiodos, $activos, $pasivos, $letras, $listacuentacontablefinal, $textoacumulado, $listaestado, $listaestadodetalle, $listaestador, $listaestadodetaller, $reporte) {
            $excel->sheet('SF', function ($sheet) use ($textoempresa, $textoalal, $listaperiodos, $activos, $pasivos, $letras) {
                $sheet->loadView('reporte/excel/contenedorsituacionfinancieraaux')->with('titulo', $textoempresa)
                    ->with('subtitulo', $textoalal)->with('periodos', $listaperiodos)->with('activos', $activos)->with('pasivos', $pasivos);

                $sheet->setStyle([
                    'font' => [
                        'name' => 'Cambria',   // tu fuente
                        'size' => 10,          // tamaño
                    ]
                ]);

                $letramerge = $letras[(count($listaperiodos) * 2) + 4];

                $sheet->mergeCells('A1:' . $letramerge . '1');
                $sheet->mergeCells('A2:' . $letramerge . '2');
                $sheet->mergeCells('A3:' . $letramerge . '3');
                $sheet->mergeCells('A4:' . $letramerge . '4');

                $sheet->cell('A1:A4', function ($cell) {
                    $cell->setFont([
                        'bold' => true,
                        'italic' => true
                    ]);
                    $cell->setAlignment('center');
                });

                $letranumerica01 = $letras[1] . ':' . $letras[count($listaperiodos)];
                $letranumerica02 = $letras[count($listaperiodos) + 3] . ':' . $letras[(count($listaperiodos) * 2) + 2];

                $sheet->setColumnFormat([
                    $letranumerica01 => '#,##0.00',
                    $letranumerica02 => '#,##0.00',
                ]);

                $letratitulos = 'A';
                $letratitulos01 = $letras[count($listaperiodos) + 2];

                foreach ($activos as $index => $activo) {
                    if ($activo["IND_CAB"] === "G" or $activo["IND_CAB"] === "H" or $activo["IND_CAB"] === "C") {
                        $sheet->cell($letratitulos . ($index + 6), function ($cell) {
                            $cell->setBorder('thin', 'none', 'double', 'none'); // top bottom only
                            $cell->setFont([
                                'bold' => true
                            ]);
                        });
                        foreach ($listaperiodos as $index01 => $periodoaux) {
                            $sheet->cell($letras[$index01 + 1] . ($index + 6), function ($cell) {
                                $cell->setBorder('thin', 'none', 'double', 'none'); // top bottom only
                                $cell->setFont([
                                    'bold' => true
                                ]);
                            });
                        }
                    }
                    if ($activo["IND_CAB"] === "F") {
                        $sheet->cell($letratitulos . ($index + 6), function ($cell) {
                            $cell->setBorder('double', 'none', 'none', 'none'); // top only
                            $cell->setFont([
                                'bold' => true
                            ]);
                        });
                        foreach ($listaperiodos as $index01 => $periodoaux) {
                            $sheet->cell($letras[$index01 + 1] . ($index + 6), function ($cell) {
                                $cell->setBorder('double', 'none', 'none', 'none'); // top bottom only
                                $cell->setFont([
                                    'bold' => true
                                ]);
                            });
                        }
                    }
                    if ($activo["IND_CAB"] === "B") {
                        $sheet->cell($letratitulos . ($index + 6), function ($cell) {
                            $cell->setBorder('none', 'none', 'thin', 'none'); // bottom only
                            $cell->setFont([
                                'bold' => true
                            ]);
                        });
                        foreach ($listaperiodos as $index01 => $periodoaux) {
                            $sheet->cell($letras[$index01 + 1] . ($index + 6), function ($cell) {
                                $cell->setBorder('none', 'none', 'thin', 'none'); // top bottom only
                                $cell->setFont([
                                    'bold' => true
                                ]);
                            });
                        }
                    }
                }

                foreach ($pasivos as $index => $pasivo) {
                    if ($pasivo["IND_CAB"] === "G" or $pasivo["IND_CAB"] === "H" or $pasivo["IND_CAB"] === "C") {
                        $sheet->cell($letratitulos01 . ($index + 6), function ($cell) {
                            $cell->setBorder('thin', 'none', 'double', 'none'); // top bottom only
                            $cell->setFont([
                                'bold' => true
                            ]);
                        });
                        foreach ($listaperiodos as $index01 => $periodoaux) {
                            $sheet->cell($letras[$index01 + 3 + count($listaperiodos)] . ($index + 6), function ($cell) {
                                $cell->setBorder('thin', 'none', 'double', 'none'); // top bottom only
                                $cell->setFont([
                                    'bold' => true
                                ]);
                            });
                        }
                    }
                    if ($pasivo["IND_CAB"] === "F") {
                        $sheet->cell($letratitulos01 . ($index + 6), function ($cell) {
                            $cell->setBorder('double', 'none', 'none', 'none'); // top only
                            $cell->setFont([
                                'bold' => true
                            ]);
                        });
                        foreach ($listaperiodos as $index01 => $periodoaux) {
                            $sheet->cell($letras[$index01 + 3 + count($listaperiodos)] . ($index + 6), function ($cell) {
                                $cell->setBorder('double', 'none', 'none', 'none'); // top bottom only
                                $cell->setFont([
                                    'bold' => true
                                ]);
                            });
                        }
                    }
                    if ($pasivo["IND_CAB"] === "B") {
                        $sheet->cell($letratitulos01 . ($index + 6), function ($cell) {
                            $cell->setBorder('none', 'none', 'thin', 'none'); // bottom only
                            $cell->setFont([
                                'bold' => true
                            ]);
                        });
                        foreach ($listaperiodos as $index01 => $periodoaux) {
                            $sheet->cell($letras[$index01 + 3 + count($listaperiodos)] . ($index + 6), function ($cell) {
                                $cell->setBorder('none', 'none', 'thin', 'none'); // top bottom only
                                $cell->setFont([
                                    'bold' => true
                                ]);
                            });
                        }
                    }
                }
            });

            $excel->sheet('Anexo SF', function ($sheet) use ($textoempresa, $textoalal, $listaperiodos, $letras, $listacuentacontablefinal) {
                $sheet->loadView('reporte/excel/contenedorsituacionfinancieraauxdetalle')->with('titulo', $textoempresa)
                    ->with('subtitulo', $textoalal)->with('periodos', $listaperiodos)->with('listacuentacontable', $listacuentacontablefinal);

                $sheet->setStyle([
                    'font' => [
                        'name' => 'Cambria',   // tu fuente
                        'size' => 9,          // tamaño
                    ]
                ]);

                $letramerge = $letras[count($listaperiodos)];

                $sheet->mergeCells('A1:' . $letramerge . '1');
                $sheet->mergeCells('A2:' . $letramerge . '2');
                $sheet->mergeCells('A3:' . $letramerge . '3');
                $sheet->mergeCells('A4:' . $letramerge . '4');

                $sheet->cell('A1:A4', function ($cell) {
                    $cell->setFont([
                        'bold' => true,
                        'italic' => true
                    ]);
                    $cell->setAlignment('center');
                });

                $letranumerica01 = $letras[1] . ':' . $letras[count($listaperiodos)];

                $sheet->setColumnFormat([
                    $letranumerica01 => '#,##0.00',
                ]);

                foreach ($listaperiodos as $index01 => $periodoaux) {
                    $sheet->cell($letras[$index01 + 1] . '6', function ($cell) {
                        $cell->setBorder('none', 'none', 'thin', 'none'); // top bottom only
                        $cell->setFont([
                            'bold' => true
                        ]);
                    });
                }

                $letratitulos01 = "A";

                foreach ($listacuentacontablefinal as $index => $pasivo) {
                    if (in_array($pasivo['IND_CAB'], ['B', 'C', 'D', 'F', 'G', 'H'], true)) {
                        $sheet->cell($letratitulos01 . ($index + 6), function ($cell) {
                            $cell->setFont([
                                'bold' => true
                            ]);
                        });
                    }
                    if (in_array($pasivo['IND_CAB'], ['F', 'G', 'H'], true)) {
                        foreach ($listaperiodos as $index01 => $periodoaux) {
                            $sheet->cell($letras[$index01 + 1] . ($index + 6), function ($cell) {
                                $cell->setBorder('thin', 'none', 'double', 'none'); // top bottom only
                                $cell->setFont([
                                    'bold' => true
                                ]);
                            });
                        }
                    }
                }

            });

            if ($reporte === 'CONSOLIDADO') {
                $excel->sheet('EGyP Fun', function ($sheet) use ($textoempresa, $textoalal, $listaperiodos, $letras, $textoacumulado, $listaestado) {
                    $sheet->loadView('reporte/excel/contenedorestadoresultados')->with('titulo', $textoempresa)
                        ->with('subtitulo', $textoalal)->with('periodos', $listaperiodos)->with('subtitulo02', $textoacumulado)->with('listacuentacontable', $listaestado);

                    $sheet->setStyle([
                        'font' => [
                            'name' => 'Cambria',   // tu fuente
                            'size' => 10,          // tamaño
                        ]
                    ]);

                    $letramerge = $letras[count($listaperiodos) + 2];

                    $sheet->mergeCells('A1:' . $letramerge . '1');
                    $sheet->mergeCells('A2:' . $letramerge . '2');
                    $sheet->mergeCells('A3:' . $letramerge . '3');
                    $sheet->mergeCells('A4:' . $letramerge . '4');
                    $sheet->mergeCells('A6:A7');

                    $sheet->cell('A1:A4', function ($cell) {
                        $cell->setFont([
                            'bold' => true,
                            'italic' => true
                        ]);
                        $cell->setAlignment('center');
                    });

                    $letranumerica01 = $letras[1] . ':' . $letras[count($listaperiodos) + 2];

                    $sheet->setColumnFormat([
                        $letranumerica01 => '#,##0.00',
                    ]);

                    foreach ($listaperiodos as $index01 => $periodoaux) {
                        $sheet->mergeCells($letras[$index01 + 1] . '6:' . $letras[$index01 + 1] . '7');
                        $sheet->cell($letras[$index01 + 1] . '6', function ($cell) {
                            $cell->setBorder('thin', 'thin', 'thin', 'thin'); // top bottom only
                            $cell->setFont([
                                'bold' => true
                            ]);
                            $cell->setAlignment('center', 'center'); // horizontal y vertical
                            $cell->setBackground('#D9D9D9'); // gris claro
                        });
                    }

                    $sheet->mergeCells($letras[count($listaperiodos) + 1] . '6:' . $letras[count($listaperiodos) + 2] . '6');
                    $sheet->cell($letras[count($listaperiodos) + 1] . '6', function ($cell) {
                        $cell->setBorder('thin', 'thin', 'thin', 'thin'); // top bottom only
                        $cell->setFont([
                            'bold' => true
                        ]);
                        $cell->setAlignment('center');
                        $cell->setBackground('#D9D9D9'); // gris claro
                    });

                    $sheet->cell($letras[count($listaperiodos) + 1] . '7', function ($cell) {
                        $cell->setBorder('thin', 'thin', 'thin', 'thin'); // top bottom only
                        $cell->setFont([
                            'bold' => true
                        ]);
                        $cell->setAlignment('center');
                        $cell->setBackground('#D9D9D9'); // gris claro
                    });

                    $sheet->cell($letras[count($listaperiodos) + 2] . '7', function ($cell) {
                        $cell->setBorder('thin', 'thin', 'thin', 'thin'); // top bottom only
                        $cell->setFont([
                            'bold' => true
                        ]);
                        $cell->setAlignment('center');
                        $cell->setBackground('#D9D9D9'); // gris claro
                    });

                    $letratitulos01 = "A";

                    foreach ($listaestado as $index => $pasivo) {
                        if (in_array($pasivo['IND_CAB'], ['B'], true)) {
                            $sheet->cell($letratitulos01 . ($index + 7), function ($cell) {
                                $cell->setBorder('thin', 'thin', 'thin', 'thin'); // top bottom only
                            });
                            $sheet->cell($letras[count($listaperiodos) + 1] . ($index + 7), function ($cell) {
                                $cell->setBorder('thin', 'thin', 'thin', 'thin'); // top bottom only
                            });

                            $sheet->cell($letras[count($listaperiodos) + 2] . ($index + 7), function ($cell) {
                                $cell->setBorder('thin', 'thin', 'thin', 'thin'); // top bottom only
                            });
                        } else {
                            $sheet->cell($letratitulos01 . ($index + 7), function ($cell) {
                                $cell->setBorder('thin', 'thin', 'thin', 'thin'); // top bottom only
                                $cell->setFont([
                                    'bold' => true
                                ]);
                            });
                            $sheet->cell($letras[count($listaperiodos) + 1] . ($index + 7), function ($cell) {
                                $cell->setBorder('thin', 'thin', 'thin', 'thin'); // top bottom only
                                $cell->setFont([
                                    'bold' => true
                                ]);
                            });

                            $sheet->cell($letras[count($listaperiodos) + 2] . ($index + 7), function ($cell) {
                                $cell->setBorder('thin', 'thin', 'thin', 'thin'); // top bottom only
                                $cell->setFont([
                                    'bold' => true
                                ]);
                            });
                        }
                        if (in_array($pasivo['IND_CAB'], ['G'], true)) {
                            foreach ($listaperiodos as $index01 => $periodoaux) {
                                $sheet->cell($letras[$index01 + 1] . ($index + 7), function ($cell) {
                                    $cell->setBorder('thin', 'thin', 'thin', 'thin'); // top bottom only
                                    $cell->setFont([
                                        'bold' => true
                                    ]);
                                });
                            }
                        } else {
                            foreach ($listaperiodos as $index01 => $periodoaux) {
                                $sheet->cell($letras[$index01 + 1] . ($index + 7), function ($cell) {
                                    $cell->setBorder('thin', 'thin', 'thin', 'thin'); // top bottom only
                                });
                            }
                        }

                    }

                });

                $excel->sheet('Anexo EGyP Fun', function ($sheet) use ($textoempresa, $textoalal, $listaperiodos, $letras, $textoacumulado, $listaestadodetalle) {
                    $sheet->loadView('reporte/excel/contenedorestadoresultadosdetalle')->with('titulo', $textoempresa)
                        ->with('subtitulo', $textoalal)->with('periodos', $listaperiodos)->with('subtitulo02', $textoacumulado)->with('listacuentacontable', $listaestadodetalle);

                    $sheet->setStyle([
                        'font' => [
                            'name' => 'Cambria',   // tu fuente
                            'size' => 10,          // tamaño
                        ]
                    ]);

                    $letramerge = $letras[count($listaperiodos) + 1];

                    $sheet->mergeCells('A1:' . $letramerge . '1');
                    $sheet->mergeCells('A2:' . $letramerge . '2');
                    $sheet->mergeCells('A3:' . $letramerge . '3');
                    $sheet->mergeCells('A4:' . $letramerge . '4');

                    $sheet->cell('A1:A4', function ($cell) {
                        $cell->setFont([
                            'bold' => true,
                            'italic' => true
                        ]);
                        $cell->setAlignment('center');
                    });

                    $letranumerica01 = $letras[1] . ':' . $letras[count($listaperiodos) + 1];

                    $sheet->setColumnFormat([
                        $letranumerica01 => '#,##0.00',
                    ]);

                });

                $excel->sheet('EGyP Nat', function ($sheet) use ($textoempresa, $textoalal, $listaperiodos, $letras, $textoacumulado, $listaestador) {
                    $sheet->loadView('reporte/excel/contenedorestadoresultadosnaturaleza')->with('titulo', $textoempresa)
                        ->with('subtitulo', $textoalal)->with('periodos', $listaperiodos)->with('subtitulo02', $textoacumulado)->with('listacuentacontable', $listaestador);

                    $sheet->setStyle([
                        'font' => [
                            'name' => 'Cambria',   // tu fuente
                            'size' => 10,          // tamaño
                        ]
                    ]);

                    $letramerge = $letras[count($listaperiodos) + 2];

                    $sheet->mergeCells('A1:' . $letramerge . '1');
                    $sheet->mergeCells('A2:' . $letramerge . '2');
                    $sheet->mergeCells('A3:' . $letramerge . '3');
                    $sheet->mergeCells('A4:' . $letramerge . '4');
                    $sheet->mergeCells('A6:A7');

                    $sheet->cell('A1:A4', function ($cell) {
                        $cell->setFont([
                            'bold' => true,
                            'italic' => true
                        ]);
                        $cell->setAlignment('center');
                    });

                    $letranumerica01 = $letras[1] . ':' . $letras[count($listaperiodos) + 2];

                    $sheet->setColumnFormat([
                        $letranumerica01 => '#,##0.00',
                    ]);

                    foreach ($listaperiodos as $index01 => $periodoaux) {
                        $sheet->mergeCells($letras[$index01 + 1] . '6:' . $letras[$index01 + 1] . '7');
                        $sheet->cell($letras[$index01 + 1] . '6', function ($cell) {
                            $cell->setBorder('thin', 'thin', 'thin', 'thin'); // top bottom only
                            $cell->setFont([
                                'bold' => true
                            ]);
                            $cell->setAlignment('center', 'center'); // horizontal y vertical
                            $cell->setBackground('#D9D9D9'); // gris claro
                        });
                    }

                    $sheet->mergeCells($letras[count($listaperiodos) + 1] . '6:' . $letras[count($listaperiodos) + 2] . '6');
                    $sheet->cell($letras[count($listaperiodos) + 1] . '6', function ($cell) {
                        $cell->setBorder('thin', 'thin', 'thin', 'thin'); // top bottom only
                        $cell->setFont([
                            'bold' => true
                        ]);
                        $cell->setAlignment('center');
                        $cell->setBackground('#D9D9D9'); // gris claro
                    });

                    $sheet->cell($letras[count($listaperiodos) + 1] . '7', function ($cell) {
                        $cell->setBorder('thin', 'thin', 'thin', 'thin'); // top bottom only
                        $cell->setFont([
                            'bold' => true
                        ]);
                        $cell->setAlignment('center');
                        $cell->setBackground('#D9D9D9'); // gris claro
                    });

                    $sheet->cell($letras[count($listaperiodos) + 2] . '7', function ($cell) {
                        $cell->setBorder('thin', 'thin', 'thin', 'thin'); // top bottom only
                        $cell->setFont([
                            'bold' => true
                        ]);
                        $cell->setAlignment('center');
                        $cell->setBackground('#D9D9D9'); // gris claro
                    });

                    $letratitulos01 = "A";

                    foreach ($listaestador as $index => $pasivo) {
                        if (in_array($pasivo['IND_CAB'], ['B'], true)) {
                            $sheet->cell($letratitulos01 . ($index + 7), function ($cell) {
                                $cell->setBorder('thin', 'thin', 'thin', 'thin'); // top bottom only
                            });
                            $sheet->cell($letras[count($listaperiodos) + 1] . ($index + 7), function ($cell) {
                                $cell->setBorder('thin', 'thin', 'thin', 'thin'); // top bottom only
                            });

                            $sheet->cell($letras[count($listaperiodos) + 2] . ($index + 7), function ($cell) {
                                $cell->setBorder('thin', 'thin', 'thin', 'thin'); // top bottom only
                            });
                        } else {
                            $sheet->cell($letratitulos01 . ($index + 7), function ($cell) {
                                $cell->setBorder('thin', 'thin', 'thin', 'thin'); // top bottom only
                                $cell->setFont([
                                    'bold' => true
                                ]);
                            });
                            $sheet->cell($letras[count($listaperiodos) + 1] . ($index + 7), function ($cell) {
                                $cell->setBorder('thin', 'thin', 'thin', 'thin'); // top bottom only
                                $cell->setFont([
                                    'bold' => true
                                ]);
                            });

                            $sheet->cell($letras[count($listaperiodos) + 2] . ($index + 7), function ($cell) {
                                $cell->setBorder('thin', 'thin', 'thin', 'thin'); // top bottom only
                                $cell->setFont([
                                    'bold' => true
                                ]);
                            });
                        }
                        if (in_array($pasivo['IND_CAB'], ['G'], true)) {
                            foreach ($listaperiodos as $index01 => $periodoaux) {
                                $sheet->cell($letras[$index01 + 1] . ($index + 7), function ($cell) {
                                    $cell->setBorder('thin', 'thin', 'thin', 'thin'); // top bottom only
                                    $cell->setFont([
                                        'bold' => true
                                    ]);
                                });
                            }
                        } else {
                            foreach ($listaperiodos as $index01 => $periodoaux) {
                                $sheet->cell($letras[$index01 + 1] . ($index + 7), function ($cell) {
                                    $cell->setBorder('thin', 'thin', 'thin', 'thin'); // top bottom only
                                });
                            }
                        }

                    }

                });

                $excel->sheet('Anexo EGyP Nat', function ($sheet) use ($textoempresa, $textoalal, $listaperiodos, $letras, $textoacumulado, $listaestadodetaller) {
                    $sheet->loadView('reporte/excel/contenedorestadoresultadosdetallenaturaleza')->with('titulo', $textoempresa)
                        ->with('subtitulo', $textoalal)->with('periodos', $listaperiodos)->with('subtitulo02', $textoacumulado)->with('listacuentacontable', $listaestadodetaller);

                    $sheet->setStyle([
                        'font' => [
                            'name' => 'Cambria',   // tu fuente
                            'size' => 10,          // tamaño
                        ]
                    ]);

                    $letramerge = $letras[count($listaperiodos) + 1];

                    $sheet->mergeCells('A1:' . $letramerge . '1');
                    $sheet->mergeCells('A2:' . $letramerge . '2');
                    $sheet->mergeCells('A3:' . $letramerge . '3');
                    $sheet->mergeCells('A4:' . $letramerge . '4');

                    $sheet->cell('A1:A4', function ($cell) {
                        $cell->setFont([
                            'bold' => true,
                            'italic' => true
                        ]);
                        $cell->setAlignment('center');
                    });

                    $letranumerica01 = $letras[1] . ':' . $letras[count($listaperiodos) + 1];

                    $sheet->setColumnFormat([
                        $letranumerica01 => '#,##0.00',
                    ]);

                });
            }
        })->export('xlsx');
    }


    public function actionDescargarBalanceComprobacionCustomExcel(Request $request)
    {
        set_time_limit(0);
        ini_set("memory_limit", -1);
        ini_set('max_execution_time', 0);

        $anio = $request['anio'];
        $periodo_inicio_id = $request['periodo_inicio_id'];
        $periodo_fin_id = $request['periodo_fin_id'];
        $nivel = 6;
        $ind_nivel = $request['groupn'];
        $periodoinicio = CONPeriodo::where('COD_PERIODO', '=', $periodo_inicio_id)->first();
        $periodofin = CONPeriodo::where('COD_PERIODO', '=', $periodo_fin_id)->first();

        if ($ind_nivel == null or $ind_nivel == '') {
            $nivel = 6;
        }

        $listabalancecomprobaciondetail = $this->generar_balance_general($anio, Session::get('empresas_meta')->COD_EMPR, $periodoinicio->COD_MES, $periodofin->COD_MES, 'D', $nivel);
        $listabalancecomprobacionfooter = $this->generar_balance_general($anio, Session::get('empresas_meta')->COD_EMPR, $periodoinicio->COD_MES, $periodofin->COD_MES, 'F', $nivel);

        // Filtrar solo cuentas que empiezan con 6 o 9
        $listabalancecomprobaciondetail = array_filter($listabalancecomprobaciondetail, function($detalle) {
            $nro = (string)$detalle[0];
            return (isset($nro[0]) && ($nro[0] == '6' || $nro[0] == '9'));
        });

        $cuentas_map = DB::connection('sqlsrv')->table('WEB.cuentacontables')
            ->where('anio', $anio)
            ->where('empresa_id', Session::get('empresas_meta')->COD_EMPR)
            ->select('nro_cuenta', 'cuenta_contable_transferencia_debe', 'cuenta_contable_transferencia_haber')
            ->get()
            ->keyBy('nro_cuenta');

        if ($nivel != '1') {
            $sum_01 = 0.0000; $sum_02 = 0.0000; $sum_03 = 0.0000; $sum_04 = 0.0000;
            $sum_05 = 0.0000; $sum_06 = 0.0000; $sum_07 = 0.0000; $sum_08 = 0.0000;
            $sum_09 = 0.0000; $sum_10 = 0.0000; $sum_11 = 0.0000; $sum_12 = 0.0000;

            foreach ($listabalancecomprobaciondetail as $key => $detalle) {
                // Agregar lógica PCGE
                $nro_cuenta = $detalle[0];
                $pcge = '';

                // Lógica PCGE recursiva (traza hasta encontrar la 9)
                $nro_cuenta = $detalle[0];
                $pcge = '';

                if (isset($nro_cuenta[0]) && $nro_cuenta[0] == '9') {
                    $pcge = $nro_cuenta;
                } else {
                    $temp_cuenta = $nro_cuenta;
                    $visited = [$temp_cuenta];
                    $found_9 = '';
                    $last_6 = '';

                    for ($i = 0; $i < 5; $i++) {
                        if (isset($cuentas_map[$temp_cuenta])) {
                            $c = $cuentas_map[$temp_cuenta];
                            $debe = trim($c->cuenta_contable_transferencia_debe);
                            $haber = trim($c->cuenta_contable_transferencia_haber);

                            $next = '';
                            if (isset($debe[0]) && ($debe[0] == '6' || $debe[0] == '9')) {
                                $next = $debe;
                            } elseif (isset($haber[0]) && ($haber[0] == '6' || $haber[0] == '9')) {
                                $next = $haber;
                            }

                            if ($next != '' && !in_array($next, $visited)) {
                                if ($next[0] == '9') {
                                    $found_9 = $next;
                                    break;
                                } else {
                                    $last_6 = $next;
                                    $temp_cuenta = $next;
                                    $visited[] = $temp_cuenta;
                                }
                            } else {
                                break;
                            }
                        } else {
                            break;
                        }
                    }

                    if ($found_9 != '') {
                        $pcge = $found_9;
                    } elseif ($last_6 != '') {
                        $pcge = $last_6;
                    } else {
                        $pcge = $nro_cuenta;
                    }
                }
                $listabalancecomprobaciondetail[$key]['PCGE'] = $pcge;

                $sum_01 += $detalle[2]; $sum_02 += $detalle[3]; $sum_03 += $detalle[4]; $sum_04 += $detalle[5];
                $sum_05 += $detalle[6]; $sum_06 += $detalle[7]; $sum_07 += $detalle[8]; $sum_08 += $detalle[9];
                $sum_09 += $detalle[10]; $sum_10 += $detalle[11]; $sum_11 += $detalle[12]; $sum_12 += $detalle[13];
            }

            $sum_fun_07 = $sum_07 < $sum_08 ? $sum_08 - $sum_07 : 0.0000;
            $sum_fun_08 = $sum_08 < $sum_07 ? $sum_07 - $sum_08 : 0.0000;
            $sum_fun_09 = $sum_09 < $sum_10 ? $sum_10 - $sum_09 : 0.0000;
            $sum_fun_10 = $sum_10 < $sum_09 ? $sum_09 - $sum_10 : 0.0000;
            $sum_fun_11 = $sum_11 < $sum_12 ? $sum_12 - $sum_11 : 0.0000;
            $sum_fun_12 = $sum_12 < $sum_11 ? $sum_11 - $sum_12 : 0.0000;

            $sum_bal_01 = $sum_01; $sum_bal_02 = $sum_02; $sum_bal_03 = $sum_03; $sum_bal_04 = $sum_04;
            $sum_bal_05 = $sum_05; $sum_bal_06 = $sum_06;
            $sum_bal_07 = 0.0000 + $sum_fun_07; $sum_bal_08 = 0.0000 + $sum_fun_08;
            $sum_bal_09 = 0.0000 + $sum_fun_09; $sum_bal_10 = 0.0000 + $sum_fun_10;
            $sum_bal_11 = 0.0000 + $sum_fun_11; $sum_bal_12 = 0.0000 + $sum_fun_12;

            $listafooteraux = array();
            $ind = 0;
            foreach ($listabalancecomprobacionfooter as $footer) {
                switch ($ind) {
                    case 0:
                        $footer[2] = $sum_01; $footer[3] = $sum_02; $footer[4] = $sum_03; $footer[5] = $sum_04;
                        $footer[6] = $sum_05; $footer[7] = $sum_06; $footer[8] = $sum_07; $footer[9] = $sum_08;
                        $footer[10] = $sum_09; $footer[11] = $sum_10; $footer[12] = $sum_11; $footer[13] = $sum_12;
                        break;
                    case 1:
                        $footer[8] = $sum_fun_07; $footer[9] = $sum_fun_08; $footer[10] = $sum_fun_09;
                        $footer[11] = $sum_fun_10; $footer[12] = $sum_fun_11; $footer[13] = $sum_fun_12;
                        break;
                    case 2:
                        $footer[2] = $sum_bal_01; $footer[3] = $sum_bal_02; $footer[4] = $sum_bal_03; $footer[5] = $sum_bal_04;
                        $footer[6] = $sum_bal_05; $footer[7] = $sum_bal_06; $footer[8] = $sum_bal_07; $footer[9] = $sum_bal_08;
                        $footer[10] = $sum_bal_09; $footer[11] = $sum_bal_10; $footer[12] = $sum_bal_11; $footer[13] = $sum_bal_12;
                        break;
                }
                $listafooteraux[] = $footer;
                $ind++;
            }
            $listabalancecomprobacionfooter = $listafooteraux;
        } else {
            foreach ($listabalancecomprobaciondetail as $key => $detalle) {
                $nro_cuenta = $detalle[0];
                $pcge = '';
                if (isset($cuentas_map[$nro_cuenta])) {
                    $c = $cuentas_map[$nro_cuenta];
                    $debe = trim($c->cuenta_contable_transferencia_debe);
                    $haber = trim($c->cuenta_contable_transferencia_haber);
                    if (isset($debe[0]) && ($debe[0] == '6' || $debe[0] == '9')) {
                        $pcge = $debe;
                    } elseif (isset($haber[0]) && ($haber[0] == '6' || $haber[0] == '9')) {
                        $pcge = $haber;
                    }
                }
                $listabalancecomprobaciondetail[$key]['PCGE'] = $pcge;
            }
        }

        $titulo = 'BALANCE-COMPROBACION-PERSONALIZADO-' . Session::get('empresas_meta')->NOM_EMPR;

        // Calcular resumen por PCGE
        $resumen_pcge = [];
        foreach ($listabalancecomprobaciondetail as $detalle) {
            $p = $detalle['PCGE'] ?: 'SIN_PCGE';
            if (!isset($resumen_pcge[$p])) {
                $resumen_pcge[$p] = ['perd_nat' => 0, 'gan_nat' => 0, 'perd_fun' => 0];
            }
            $resumen_pcge[$p]['perd_nat'] += $detalle[10]; // Est. Naturaleza Perdidas
            $resumen_pcge[$p]['gan_nat'] += $detalle[11]; // Est. Naturaleza Ganancias
            $resumen_pcge[$p]['perd_fun'] += $detalle[12]; // Est. Función Perdidas
        }

        // Crear mapa de diferencias para la vista principal
        $pcge_diffs = [];
        foreach ($resumen_pcge as $pcge => $totales) {
            // (Perd nat - Gan nat) - Perd fun
            $pcge_diffs[$pcge] = round(($totales['perd_nat'] - $totales['gan_nat']) - $totales['perd_fun'], 4);
        }

        return Excel::create($titulo, function ($excel) use ($listabalancecomprobaciondetail, $listabalancecomprobacionfooter, $resumen_pcge, $pcge_diffs) {
            $excel->sheet('Balance', function ($sheet) use ($listabalancecomprobaciondetail, $listabalancecomprobacionfooter, $pcge_diffs) {
                $sheet->setAutoFilter('A1:Z1');
                $sheet->setColumnFormat(array('D:Z' => '0.0000'));
                $sheet->loadView('reporte/excel/listabalancecomprobacioncustom')
                    ->with('listabalancecomprobacion', $listabalancecomprobaciondetail)
                    ->with('listabalancecomprobacionfooter', $listabalancecomprobacionfooter)
                    ->with('pcge_diffs', $pcge_diffs);
            });

            $excel->sheet('Resumen PCGE', function ($sheet) use ($resumen_pcge) {
                $data = [];
                $data[] = ['PCGE', 'Nat. Perdidas', 'Nat. Ganancias', 'Fun. Perdidas', 'Diferencia', 'Estado'];

                foreach ($resumen_pcge as $pcge => $totales) {
                    $diff = round(($totales['perd_nat'] - $totales['gan_nat']) - $totales['perd_fun'], 4);
                    $data[] = [
                        $pcge,
                        $totales['perd_nat'],
                        $totales['gan_nat'],
                        $totales['perd_fun'],
                        $diff,
                        $diff == 0 ? 'OK' : 'DESCUADRADO'
                    ];
                }

                $sheet->fromArray($data, null, 'A1', false, false);
                $sheet->setColumnFormat(['B:E' => '0.0000']);
                $sheet->row(1, function($row) {
                    $row->setFontWeight('bold');
                });
            });
        })->export('xlsx');
    }

    public function actionDescargarBalanceComprobacionExcel(Request $request)
    {

        set_time_limit(0);
        ini_set("memory_limit", -1);
        ini_set('max_execution_time', 0);

        $anio = $request['anio'];
        $periodo_inicio_id = $request['periodo_inicio_id'];
        $periodo_fin_id = $request['periodo_fin_id'];
        //$idopcion = $request['idopcion'];
        $nivel = $request['digitos'];
        $ind_nivel = $request['groupn'];
        $periodoinicio = CONPeriodo::where('COD_PERIODO', '=', $periodo_inicio_id)->first();
        $periodofin = CONPeriodo::where('COD_PERIODO', '=', $periodo_fin_id)->first();

        $textoalal = "";

        \Carbon\Carbon::setLocale('es');
        setlocale(LC_TIME, 'es_ES.UTF-8'); // importante para que los meses salgan en español

        $fecha = $periodoinicio->FEC_INICIO; // viene como 2025-01-01
        $texto = \Carbon\Carbon::parse($fecha)->formatLocalized('%d de %B del %Y');
        $fecha2 = $periodofin->FEC_FIN; // viene como 2025-01-01
        $texto2 = \Carbon\Carbon::parse($fecha2)->formatLocalized('%d de %B del %Y');
        $textoalal = $textoalal . "Del " . $texto. " Al " . $texto2;
        $textoempresa = Session::get('empresas_meta')->NOM_EMPR;

        if ($ind_nivel == null or $ind_nivel == '') {
            $nivel = 1;
        }

        /*
                $periodo_array 			=   CONPeriodo::where('COD_ANIO','=',$anio)
                                            ->where('COD_EMPR','=',Session::get('empresas_meta')->COD_EMPR)
                                            ->where('CON.PERIODO.COD_MES','>=',$periodoinicio->COD_MES)
                                            ->where('CON.PERIODO.COD_MES','<=',$periodofin->COD_MES)
                                            ->pluck('COD_PERIODO')->toArray();

                $suma 					= 	WEBAsiento::join('WEB.asientomovimientos', 'WEB.asientomovimientos.COD_ASIENTO', '=', 'WEB.asientos.COD_ASIENTO')
                                            ->join('CON.PERIODO', 'CON.PERIODO.COD_PERIODO', '=', 'WEB.asientos.COD_PERIODO')
                                            ->where('WEB.asientos.COD_CATEGORIA_ESTADO_ASIENTO','=','IACHTE0000000025')
                                            ->where('WEB.asientos.COD_ESTADO','=','1')
                                            ->where('WEB.asientomovimientos.COD_ESTADO ','=','1')
                                            ->where('WEB.asientos.COD_EMPR','=',Session::get('empresas_meta')->COD_EMPR)
                                            ->whereIn('CON.PERIODO.COD_PERIODO', $periodo_array);


                $array_cuenta 			=	$suma->select('TXT_CUENTA_CONTABLE')->distinct()->pluck('TXT_CUENTA_CONTABLE')->toArray();

                $listacuentacontable 	= 	$this->pc_lista_cuentas_contable_array_cuenta(Session::get('empresas_meta')->COD_EMPR,$anio,$array_cuenta);


                $sumat 					= 	WEBAsiento::join('WEB.asientomovimientos', 'WEB.asientomovimientos.COD_ASIENTO', '=', 'WEB.asientos.COD_ASIENTO')
                                            ->join('CON.PERIODO', 'CON.PERIODO.COD_PERIODO', '=', 'WEB.asientos.COD_PERIODO')
                                            ->where('WEB.asientos.COD_CATEGORIA_ESTADO_ASIENTO','=','IACHTE0000000025')
                                            ->where('WEB.asientos.COD_ESTADO','=','1')
                                            ->where('WEB.asientomovimientos.COD_ESTADO ','=','1')
                                            ->where('WEB.asientos.COD_EMPR','=',Session::get('empresas_meta')->COD_EMPR)
                                            ->whereIn('CON.PERIODO.COD_PERIODO', $periodo_array)->get();
        */
        $funcion = $this;

        $listabalancecomprobaciondetail = $this->generar_balance_general($anio, Session::get('empresas_meta')->COD_EMPR, $periodoinicio->COD_MES, $periodofin->COD_MES, 'D', $nivel);
        $listabalancecomprobacionfooter = $this->generar_balance_general($anio, Session::get('empresas_meta')->COD_EMPR, $periodoinicio->COD_MES, $periodofin->COD_MES, 'F', $nivel);

        /*if ($nivel != '1') {

            $sum_01 = 0.0000;
            $sum_02 = 0.0000;
            $sum_03 = 0.0000;
            $sum_04 = 0.0000;
            $sum_05 = 0.0000;
            $sum_06 = 0.0000;
            $sum_07 = 0.0000;
            $sum_08 = 0.0000;
            $sum_09 = 0.0000;
            $sum_10 = 0.0000;
            $sum_11 = 0.0000;
            $sum_12 = 0.0000;

            $sum_fun_01 = 0.0000;
            $sum_fun_02 = 0.0000;
            $sum_fun_03 = 0.0000;
            $sum_fun_04 = 0.0000;
            $sum_fun_05 = 0.0000;
            $sum_fun_06 = 0.0000;
            $sum_fun_07 = 0.0000;
            $sum_fun_08 = 0.0000;
            $sum_fun_09 = 0.0000;
            $sum_fun_10 = 0.0000;
            $sum_fun_11 = 0.0000;
            $sum_fun_12 = 0.0000;

            $sum_bal_01 = 0.0000;
            $sum_bal_02 = 0.0000;
            $sum_bal_03 = 0.0000;
            $sum_bal_04 = 0.0000;
            $sum_bal_05 = 0.0000;
            $sum_bal_06 = 0.0000;
            $sum_bal_07 = 0.0000;
            $sum_bal_08 = 0.0000;
            $sum_bal_09 = 0.0000;
            $sum_bal_10 = 0.0000;
            $sum_bal_11 = 0.0000;
            $sum_bal_12 = 0.0000;

            foreach ($listabalancecomprobaciondetail as $key => $detalle) {
                $sum_01 = $sum_01 + $detalle[2];
                $sum_02 = $sum_02 + $detalle[3];
                $sum_03 = $sum_03 + $detalle[4];
                $sum_04 = $sum_04 + $detalle[5];
                $sum_05 = $sum_05 + $detalle[6];
                $sum_06 = $sum_06 + $detalle[7];
                $sum_07 = $sum_07 + $detalle[8];
                $sum_08 = $sum_08 + $detalle[9];
                $sum_09 = $sum_09 + $detalle[10];
                $sum_10 = $sum_10 + $detalle[11];
                $sum_11 = $sum_11 + $detalle[12];
                $sum_12 = $sum_12 + $detalle[13];
            }

            $sum_fun_07 = $sum_07 < $sum_08 ? $sum_08 - $sum_07 : 0.0000;
            $sum_fun_08 = $sum_08 < $sum_07 ? $sum_07 - $sum_08 : 0.0000;
            $sum_fun_09 = $sum_09 < $sum_10 ? $sum_10 - $sum_09 : 0.0000;
            $sum_fun_10 = $sum_10 < $sum_09 ? $sum_09 - $sum_10 : 0.0000;
            $sum_fun_11 = $sum_11 < $sum_12 ? $sum_12 - $sum_11 : 0.0000;
            $sum_fun_12 = $sum_12 < $sum_11 ? $sum_11 - $sum_12 : 0.0000;

            $sum_bal_07 = $sum_bal_07 + $sum_fun_07;
            $sum_bal_08 = $sum_bal_08 + $sum_fun_08;
            $sum_bal_09 = $sum_bal_09 + $sum_fun_09;
            $sum_bal_10 = $sum_bal_10 + $sum_fun_10;
            $sum_bal_11 = $sum_bal_11 + $sum_fun_11;
            $sum_bal_12 = $sum_bal_12 + $sum_fun_12;

            $ind = 0;

            $listafooteraux = array();

            foreach ($listabalancecomprobacionfooter as $footer) {
                switch ($ind) {
                    case 0:
                        $footer[2] = $sum_01;
                        $footer['SALDO_INICIAL_ACREEDOR'] = $sum_01;
                        $footer[3] = $sum_02;
                        $footer['SALDO_INCIAL_DEUDOR'] = $sum_02;
                        $footer[4] = $sum_03;
                        $footer['SUMAS_DEBE'] = $sum_03;
                        $footer[5] = $sum_04;
                        $footer['SUMAS_HABER'] = $sum_04;
                        $footer[6] = $sum_05;
                        $footer['SALDO_FINAL_DEUDOR'] = $sum_05;
                        $footer[7] = $sum_06;
                        $footer['SALDO_FINAL_ACREEDOR'] = $sum_06;
                        $footer[8] = $sum_07;
                        $footer['BALANCE_ACTIVO'] = $sum_07;
                        $footer[9] = $sum_08;
                        $footer['BALANCE_PASIVO_PAT'] = $sum_08;
                        $footer[10] = $sum_09;
                        $footer['ESTADO_NATURALEZA_PERDIDAS'] = $sum_09;
                        $footer[11] = $sum_10;
                        $footer['ESTADO_NATURALEZA_GANANCIAS'] = $sum_10;
                        $footer[12] = $sum_11;
                        $footer['ESTADO_FUNCION_PERDIDAS'] = $sum_11;
                        $footer[13] = $sum_12;
                        $footer['ESTADO_FUNCION_GANANCIAS'] = $sum_12;
                        break;
                    case 1:
                        $footer[2] = $sum_fun_01;
                        $footer[3] = $sum_fun_02;
                        $footer[4] = $sum_fun_03;
                        $footer[5] = $sum_fun_04;
                        $footer[6] = $sum_fun_05;
                        $footer[7] = $sum_fun_06;
                        $footer[8] = $sum_fun_07;
                        $footer[9] = $sum_fun_08;
                        $footer[10] = $sum_fun_09;
                        $footer[11] = $sum_fun_10;
                        $footer[12] = $sum_fun_11;
                        $footer[13] = $sum_fun_12;

                        $footer['SALDO_INICIAL_ACREEDOR'] = $sum_fun_01;
                        $footer['SALDO_INCIAL_DEUDOR'] = $sum_fun_02;
                        $footer['SUMAS_DEBE'] = $sum_fun_03;
                        $footer['SUMAS_HABER'] = $sum_fun_04;
                        $footer['SALDO_FINAL_DEUDOR'] = $sum_fun_05;
                        $footer['SALDO_FINAL_ACREEDOR'] = $sum_fun_06;
                        $footer['BALANCE_ACTIVO'] = $sum_fun_07;
                        $footer['BALANCE_PASIVO_PAT'] = $sum_fun_08;
                        $footer['ESTADO_NATURALEZA_PERDIDAS'] = $sum_fun_09;
                        $footer['ESTADO_NATURALEZA_GANANCIAS'] = $sum_fun_10;
                        $footer['ESTADO_FUNCION_PERDIDAS'] = $sum_fun_11;
                        $footer['ESTADO_FUNCION_GANANCIAS'] = $sum_fun_12;
                        break;
                    case 2:
                        $footer[2] = $sum_bal_01;
                        $footer[3] = $sum_bal_02;
                        $footer[4] = $sum_bal_03;
                        $footer[5] = $sum_bal_04;
                        $footer[6] = $sum_bal_05;
                        $footer[7] = $sum_bal_06;
                        $footer[8] = $sum_bal_07;
                        $footer[9] = $sum_bal_08;
                        $footer[10] = $sum_bal_09;
                        $footer[11] = $sum_bal_10;
                        $footer[12] = $sum_bal_11;
                        $footer[13] = $sum_bal_12;

                        $footer['SALDO_INICIAL_ACREEDOR'] = $sum_bal_01;
                        $footer['SALDO_INCIAL_DEUDOR'] = $sum_bal_02;
                        $footer['SUMAS_DEBE'] = $sum_bal_03;
                        $footer['SUMAS_HABER'] = $sum_bal_04;
                        $footer['SALDO_FINAL_DEUDOR'] = $sum_bal_05;
                        $footer['SALDO_FINAL_ACREEDOR'] = $sum_bal_06;
                        $footer['BALANCE_ACTIVO'] = $sum_bal_07;
                        $footer['BALANCE_PASIVO_PAT'] = $sum_bal_08;
                        $footer['ESTADO_NATURALEZA_PERDIDAS'] = $sum_bal_09;
                        $footer['ESTADO_NATURALEZA_GANANCIAS'] = $sum_bal_10;
                        $footer['ESTADO_FUNCION_PERDIDAS'] = $sum_bal_11;
                        $footer['ESTADO_FUNCION_GANANCIAS'] = $sum_bal_12;
                        break;
                }
                array_push($listafooteraux, $footer);
                $ind++;
            }

            $listabalancecomprobacionfooter = $listafooteraux;

        }*/

        $titulo = 'BALANCE_COMPROBACIÓN(' . $textoempresa .')('.$textoalal.')';

        Excel::create($titulo, function ($excel) use ($textoempresa, $textoalal, $listabalancecomprobaciondetail, $listabalancecomprobacionfooter) {
            $excel->sheet('Balance', function ($sheet) use ($textoempresa, $textoalal, $listabalancecomprobaciondetail, $listabalancecomprobacionfooter) {
                $sheet->setStyle([
                    'font' => [
                        'name' => 'Cambria',   // tu fuente
                        'size' => 10,          // tamaño
                    ]
                ]);

                $sheet->mergeCells('A1:N1');
                $sheet->mergeCells('A2:N2');
                $sheet->mergeCells('A3:N3');
                $sheet->mergeCells('A4:N4');

                $sheet->cell('A1:A4', function ($cell) {
                    $cell->setFont([
                        'bold' => true,
                        'italic' => true
                    ]);
                    $cell->setAlignment('center');
                });

                $sheet->setColumnFormat([
                    'C:Z' => '#,##0.00',
                ]);
                $sheet->loadView('reporte/excel/listabalancecomprobacion')->with('listabalancecomprobacion', $listabalancecomprobaciondetail)
                    ->with('listabalancecomprobacionfooter', $listabalancecomprobacionfooter)->with('titulo', $textoempresa)
                    ->with('subtitulo', $textoalal);
            });
        })->export('xlsx');

    }


    public function actionGestionBalanceComprobacion($idopcion)
    {

        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Ver');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/
        View::share('titulo', 'Balance de Comprobación');
        $sel_periodo = '';


        $anio = $this->anio;
        $array_anio_pc = $this->pc_array_anio_cuentas_contable(Session::get('empresas_meta')->COD_EMPR);
        $combo_anio_pc = $this->gn_generacion_combo_array('Seleccione año', '', $array_anio_pc);

        $combo_periodo = $this->gn_combo_periodo_xanio_xempresa($anio, Session::get('empresas_meta')->COD_EMPR, '', 'Seleccione periodo');
        $funcion = $this;
        $lista_balance = array();
        return View::make('reporte/balancecomprobacion',
            [
                'combo_anio_pc' => $combo_anio_pc,
                'combo_periodo' => $combo_periodo,
                'anio' => $anio,
                'sel_periodo' => $sel_periodo,
                'idopcion' => $idopcion,
                'funcion' => $funcion,
                'lista_balance' => $lista_balance,
                'digitos' => 2
            ]);
    }


    public function actionAjaxBuscarBalanceComprobacion(Request $request)
    {

        set_time_limit(0);
        ini_set("memory_limit", -1);
        ini_set('max_execution_time', 0);

        $anio = $request['anio'];
        $periodo_inicio_id = $request['periodo_inicio_id'];
        $periodo_fin_id = $request['periodo_fin_id'];
        $idopcion = $request['idopcion'];
        $nivel = $request['digitos'];
        $ind_nivel = $request['nivelg'];
        $periodoinicio = CONPeriodo::where('COD_PERIODO', '=', $periodo_inicio_id)->first();
        $periodofin = CONPeriodo::where('COD_PERIODO', '=', $periodo_fin_id)->first();

        if ($ind_nivel == null or $ind_nivel == '') {
            $nivel = 1;
        }

        //dd($nivel);

        /*
		$periodo_array 			=   CONPeriodo::where('COD_ANIO','=',$anio)
									->where('COD_EMPR','=',Session::get('empresas_meta')->COD_EMPR)
	    							->where('CON.PERIODO.COD_MES','>=',$periodoinicio->COD_MES)
	    							->where('CON.PERIODO.COD_MES','<=',$periodofin->COD_MES)
									->pluck('COD_PERIODO')->toArray();

	    $suma 					= 	WEBAsiento::join('WEB.asientomovimientos', 'WEB.asientomovimientos.COD_ASIENTO', '=', 'WEB.asientos.COD_ASIENTO')
	    							->join('CON.PERIODO', 'CON.PERIODO.COD_PERIODO', '=', 'WEB.asientos.COD_PERIODO')
	    							->where('WEB.asientos.COD_CATEGORIA_ESTADO_ASIENTO','=','IACHTE0000000025')
	    							->where('WEB.asientos.COD_ESTADO','=','1')
	    							->where('WEB.asientomovimientos.COD_ESTADO ','=','1')
	    							->where('WEB.asientos.COD_EMPR','=',Session::get('empresas_meta')->COD_EMPR)
	    							->whereIn('CON.PERIODO.COD_PERIODO', $periodo_array);

		$array_cuenta 			=	$suma->select('TXT_CUENTA_CONTABLE')->distinct()->pluck('TXT_CUENTA_CONTABLE')->toArray();

	    $listacuentacontable 	= 	$this->pc_lista_cuentas_contable_array_cuenta(Session::get('empresas_meta')->COD_EMPR,$anio,$array_cuenta);
*/
        /*
        $array_cuenta 	=   $suma->select('COD_CUENTA_CONTABLE')->distinct()->pluck('COD_CUENTA_CONTABLE')->toArray();

        $listacuentacontable 	= 	$this->pc_lista_cuentas_contable_array_cuenta(Session::get('empresas_meta')->COD_EMPR,$anio,$array_cuenta);
*/
        /*        $sumat 					= 	WEBAsiento::join('WEB.asientomovimientos', 'WEB.asientomovimientos.COD_ASIENTO', '=', 'WEB.asientos.COD_ASIENTO')
                                            ->join('CON.PERIODO', 'CON.PERIODO.COD_PERIODO', '=', 'WEB.asientos.COD_PERIODO')
                                            ->where('WEB.asientos.COD_CATEGORIA_ESTADO_ASIENTO','=','IACHTE0000000025')
                                            ->where('WEB.asientos.COD_ESTADO','=','1')
                                            ->where('WEB.asientomovimientos.COD_ESTADO ','=','1')
                                            ->where('WEB.asientos.COD_EMPR','=',Session::get('empresas_meta')->COD_EMPR)
                                            ->whereIn('CON.PERIODO.COD_PERIODO', $periodo_array)->get();
        */
        $funcion = $this;
        $listabalancecomprobaciondetail = $this->generar_balance_general($anio, Session::get('empresas_meta')->COD_EMPR, $periodoinicio->COD_MES, $periodofin->COD_MES, 'D', $nivel);
        $listabalancecomprobacionfooter = $this->generar_balance_general($anio, Session::get('empresas_meta')->COD_EMPR, $periodoinicio->COD_MES, $periodofin->COD_MES, 'F', $nivel);

        if ($nivel != '1') {
            $sum_01 = 0.0000;
            $sum_02 = 0.0000;
            $sum_03 = 0.0000;
            $sum_04 = 0.0000;
            $sum_05 = 0.0000;
            $sum_06 = 0.0000;
            $sum_07 = 0.0000;
            $sum_08 = 0.0000;
            $sum_09 = 0.0000;
            $sum_10 = 0.0000;
            $sum_11 = 0.0000;
            $sum_12 = 0.0000;

            $sum_fun_01 = 0.0000;
            $sum_fun_02 = 0.0000;
            $sum_fun_03 = 0.0000;
            $sum_fun_04 = 0.0000;
            $sum_fun_05 = 0.0000;
            $sum_fun_06 = 0.0000;
            $sum_fun_07 = 0.0000;
            $sum_fun_08 = 0.0000;
            $sum_fun_09 = 0.0000;
            $sum_fun_10 = 0.0000;
            $sum_fun_11 = 0.0000;
            $sum_fun_12 = 0.0000;

            $sum_bal_01 = 0.0000;
            $sum_bal_02 = 0.0000;
            $sum_bal_03 = 0.0000;
            $sum_bal_04 = 0.0000;
            $sum_bal_05 = 0.0000;
            $sum_bal_06 = 0.0000;
            $sum_bal_07 = 0.0000;
            $sum_bal_08 = 0.0000;
            $sum_bal_09 = 0.0000;
            $sum_bal_10 = 0.0000;
            $sum_bal_11 = 0.0000;
            $sum_bal_12 = 0.0000;

            foreach ($listabalancecomprobaciondetail as $detalle) {
                $sum_01 = $sum_01 + $detalle[2];
                $sum_02 = $sum_02 + $detalle[3];
                $sum_03 = $sum_03 + $detalle[4];
                $sum_04 = $sum_04 + $detalle[5];
                $sum_05 = $sum_05 + $detalle[6];
                $sum_06 = $sum_06 + $detalle[7];
                $sum_07 = $sum_07 + $detalle[8];
                $sum_08 = $sum_08 + $detalle[9];
                $sum_09 = $sum_09 + $detalle[10];
                $sum_10 = $sum_10 + $detalle[11];
                $sum_11 = $sum_11 + $detalle[12];
                $sum_12 = $sum_12 + $detalle[13];
            }

            $sum_fun_07 = $sum_07 < $sum_08 ? $sum_08 - $sum_07 : 0.0000;
            $sum_fun_08 = $sum_08 < $sum_07 ? $sum_07 - $sum_08 : 0.0000;
            $sum_fun_09 = $sum_09 < $sum_10 ? $sum_10 - $sum_09 : 0.0000;
            $sum_fun_10 = $sum_10 < $sum_09 ? $sum_09 - $sum_10 : 0.0000;
            $sum_fun_11 = $sum_11 < $sum_12 ? $sum_12 - $sum_11 : 0.0000;
            $sum_fun_12 = $sum_12 < $sum_11 ? $sum_11 - $sum_12 : 0.0000;

            $sum_bal_07 = $sum_bal_07 + $sum_fun_07;
            $sum_bal_08 = $sum_bal_08 + $sum_fun_08;
            $sum_bal_09 = $sum_bal_09 + $sum_fun_09;
            $sum_bal_10 = $sum_bal_10 + $sum_fun_10;
            $sum_bal_11 = $sum_bal_11 + $sum_fun_11;
            $sum_bal_12 = $sum_bal_12 + $sum_fun_12;

            $ind = 0;

            $listafooteraux = array();

            foreach ($listabalancecomprobacionfooter as $footer) {
                switch ($ind) {
                    case 0:
                        $footer[2] = $sum_01;
                        $footer['SALDO_INICIAL_ACREEDOR'] = $sum_01;
                        $footer[3] = $sum_02;
                        $footer['SALDO_INCIAL_DEUDOR'] = $sum_02;
                        $footer[4] = $sum_03;
                        $footer['SUMAS_DEBE'] = $sum_03;
                        $footer[5] = $sum_04;
                        $footer['SUMAS_HABER'] = $sum_04;
                        $footer[6] = $sum_05;
                        $footer['SALDO_FINAL_DEUDOR'] = $sum_05;
                        $footer[7] = $sum_06;
                        $footer['SALDO_FINAL_ACREEDOR'] = $sum_06;
                        $footer[8] = $sum_07;
                        $footer['BALANCE_ACTIVO'] = $sum_07;
                        $footer[9] = $sum_08;
                        $footer['BALANCE_PASIVO_PAT'] = $sum_08;
                        $footer[10] = $sum_09;
                        $footer['ESTADO_NATURALEZA_PERDIDAS'] = $sum_09;
                        $footer[11] = $sum_10;
                        $footer['ESTADO_NATURALEZA_GANANCIAS'] = $sum_10;
                        $footer[12] = $sum_11;
                        $footer['ESTADO_FUNCION_PERDIDAS'] = $sum_11;
                        $footer[13] = $sum_12;
                        $footer['ESTADO_FUNCION_GANANCIAS'] = $sum_12;
                        break;
                    case 1:
                        $footer[2] = $sum_fun_01;
                        $footer[3] = $sum_fun_02;
                        $footer[4] = $sum_fun_03;
                        $footer[5] = $sum_fun_04;
                        $footer[6] = $sum_fun_05;
                        $footer[7] = $sum_fun_06;
                        $footer[8] = $sum_fun_07;
                        $footer[9] = $sum_fun_08;
                        $footer[10] = $sum_fun_09;
                        $footer[11] = $sum_fun_10;
                        $footer[12] = $sum_fun_11;
                        $footer[13] = $sum_fun_12;

                        $footer['SALDO_INICIAL_ACREEDOR'] = $sum_fun_01;
                        $footer['SALDO_INCIAL_DEUDOR'] = $sum_fun_02;
                        $footer['SUMAS_DEBE'] = $sum_fun_03;
                        $footer['SUMAS_HABER'] = $sum_fun_04;
                        $footer['SALDO_FINAL_DEUDOR'] = $sum_fun_05;
                        $footer['SALDO_FINAL_ACREEDOR'] = $sum_fun_06;
                        $footer['BALANCE_ACTIVO'] = $sum_fun_07;
                        $footer['BALANCE_PASIVO_PAT'] = $sum_fun_08;
                        $footer['ESTADO_NATURALEZA_PERDIDAS'] = $sum_fun_09;
                        $footer['ESTADO_NATURALEZA_GANANCIAS'] = $sum_fun_10;
                        $footer['ESTADO_FUNCION_PERDIDAS'] = $sum_fun_11;
                        $footer['ESTADO_FUNCION_GANANCIAS'] = $sum_fun_12;
                        break;
                    case 2:
                        $footer[2] = $sum_bal_01;
                        $footer[3] = $sum_bal_02;
                        $footer[4] = $sum_bal_03;
                        $footer[5] = $sum_bal_04;
                        $footer[6] = $sum_bal_05;
                        $footer[7] = $sum_bal_06;
                        $footer[8] = $sum_bal_07;
                        $footer[9] = $sum_bal_08;
                        $footer[10] = $sum_bal_09;
                        $footer[11] = $sum_bal_10;
                        $footer[12] = $sum_bal_11;
                        $footer[13] = $sum_bal_12;

                        $footer['SALDO_INICIAL_ACREEDOR'] = $sum_bal_01;
                        $footer['SALDO_INCIAL_DEUDOR'] = $sum_bal_02;
                        $footer['SUMAS_DEBE'] = $sum_bal_03;
                        $footer['SUMAS_HABER'] = $sum_bal_04;
                        $footer['SALDO_FINAL_DEUDOR'] = $sum_bal_05;
                        $footer['SALDO_FINAL_ACREEDOR'] = $sum_bal_06;
                        $footer['BALANCE_ACTIVO'] = $sum_bal_07;
                        $footer['BALANCE_PASIVO_PAT'] = $sum_bal_08;
                        $footer['ESTADO_NATURALEZA_PERDIDAS'] = $sum_bal_09;
                        $footer['ESTADO_NATURALEZA_GANANCIAS'] = $sum_bal_10;
                        $footer['ESTADO_FUNCION_PERDIDAS'] = $sum_bal_11;
                        $footer['ESTADO_FUNCION_GANANCIAS'] = $sum_bal_12;
                        break;
                }
                array_push($listafooteraux, $footer);
                $ind++;
            }

            $listabalancecomprobacionfooter = $listafooteraux;

        }

        //dd($listabalancecomprobaciondetail);
        /*
        $variable = 0;
        foreach ($listabalancecomprobaciondetail as $detalle) {
            if($variable === 1){
                dd($detalle);
            }
            $variable = $variable + 1;
        }
        */
        /*
		return View::make('reporte/ajax/alistabalancecomprobacion',
						 [
						 	'listacuentacontable'	=> $listacuentacontable,
						 	'periodo_inicio_id'		=> $periodo_inicio_id,
						 	'periodo_fin_id'		=> $periodo_fin_id,
						 	'idopcion' 				=> $idopcion,
						 	'suma' 					=> $suma,
						 	'sumat' 				=> $sumat,
						 	'funcion' 				=> $funcion,
						 	'ajax' 					=> true,
						 ]);
*/
        //$redondeo se utilizaba antes
        return View::make('reporte/ajax/alistabalancecomprobacion',
            [
                'listabalancecomprobacion' => $listabalancecomprobaciondetail,
                'listabalancecomprobacionfooter' => $listabalancecomprobacionfooter,
                'idopcion' => $idopcion,
                'funcion' => $funcion,
                'ajax' => true
            ]);
    }

    public function actionAjaxGenerarBalanceComprobacion(Request $request)
    {
        set_time_limit(0);
        ini_set("memory_limit", -1);
        ini_set('max_execution_time', 0);

        $anio = $request['anio'];
        $periodo_inicio_id = $request['periodo_inicio_id'];
        $periodo_fin_id = $request['periodo_fin_id'];

        if (empty($anio) || empty($periodo_inicio_id) || empty($periodo_fin_id)) {
            return response()->json([
                'error' => true,
                'mensaje' => 'Seleccione el año y el rango de periodos requeridos.'
            ]);
        }

        $periodoinicio = CONPeriodo::where('COD_PERIODO', '=', $periodo_inicio_id)->first();
        $periodofin = CONPeriodo::where('COD_PERIODO', '=', $periodo_fin_id)->first();

        if (!$periodoinicio || !$periodofin) {
            return response()->json([
                'error' => true,
                'mensaje' => 'Los periodos seleccionados no son válidos.'
            ]);
        }

        try {
            DB::statement("EXEC WEB.GENERAR_BALANCE_GENERAL_V2 
                @COD_ANIO = ?, 
                @COD_EMPRESA = ?, 
                @COD_PERIODO_INI = ?, 
                @COD_PERIODO_FIN = ?, 
                @ENVIO = 'ALL'", [
                (string)$anio,
                Session::get('empresas_meta')->COD_EMPR,
                (string)$periodoinicio->COD_MES,
                (string)$periodofin->COD_MES
            ]);

            return response()->json([
                'error' => false,
                'mensaje' => 'Balance de Comprobación generado correctamente.'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => true,
                'mensaje' => 'Error al generar el Balance de Comprobación: ' . $e->getMessage()
            ]);
        }
    }

    public function actionGestionConciliacionOperacionCajaBanco($idopcion)
    {
        $fechainicio = date('Y-01-01');
        $fechafin = date('Y-m-d');
        $empresa_id = Session::get('empresas_meta')->COD_EMPR;

        $combo_centro = $this->gn_array_centro();

        $cajas_bancos = TESCajaBanco::where('COD_EMPR', '=', $empresa_id)
            ->where('COD_ESTADO', '=', 1)
            ->orderBy('TXT_BANCO', 'ASC')
            ->orderBy('TXT_CAJA_BANCO', 'ASC')
            ->get();

        $combo_caja_banco = ['' => 'TODOS'];
        foreach ($cajas_bancos as $cb) {
            $nombre_banco = trim($cb->TXT_BANCO);
            $nombre_caja = trim($cb->TXT_CAJA_BANCO);
            $label = (!empty($nombre_banco) ? $nombre_banco . ' - ' : '') . $nombre_caja;
            $combo_caja_banco[$cb->COD_CAJA_BANCO] = $label;
        }

        $cuentas_ref = TESCajaBanco::where('COD_EMPR', '=', $empresa_id)
            ->where('COD_ESTADO', '=', 1)
            ->whereNotNull('TXT_REFERENCIA')
            ->where('TXT_REFERENCIA', '<>', '')
            ->get();

        $combo_cuenta_contable = ['' => 'TODOS'];
        $cuentas_procesadas = [];
        foreach ($cuentas_ref as $cb) {
            $ref = trim($cb->TXT_REFERENCIA);
            if (!empty($ref) && !isset($cuentas_procesadas[$ref])) {
                $cuentas_procesadas[$ref] = true;
                $cc = DB::table('WEB.cuentacontables')
                    ->where('nro_cuenta', $ref)
                    ->where(function($q) use ($empresa_id) {
                        $q->where('empresa_id', $empresa_id)->orWhereNull('empresa_id')->orWhere('empresa_id', '');
                    })
                    ->orderBy('anio', 'desc')
                    ->first();
                $nombre_cuenta = $cc ? trim($cc->nombre) : '';
                if (empty($nombre_cuenta)) {
                    $nombre_cuenta = trim((!empty($cb->TXT_BANCO) ? $cb->TXT_BANCO . ' - ' : '') . $cb->TXT_CAJA_BANCO);
                }
                $combo_cuenta_contable[$ref] = $ref . ' - ' . $nombre_cuenta;
            }
        }
        ksort($combo_cuenta_contable);

        $anio_defecto = date('Y');
        $array_anio = $this->pc_array_anio_cuentas_contable($empresa_id);
        $array_periodo = $this->gn_combo_periodo_xanio_xempresa($anio_defecto, $empresa_id, '', 'Seleccione periodo');
        $combo_moneda_asiento = $this->gn_generacion_combo_categoria('MONEDA', 'Seleccione moneda', '');
        $combo_tipo_asiento = $this->gn_generacion_combo_categoria('TIPO_ASIENTO', 'Seleccione tipo asiento', '');
        $combo_tipo_documento = $this->gn_generacion_combo_tipo_documento_sunat('STD.TIPO_DOCUMENTO', 'COD_TIPO_DOCUMENTO', 'TXT_TIPO_DOCUMENTO', 'Seleccione tipo documento', '');
        $combo_tipo_descuento = $this->co_generacion_combo_detraccion('DESCUENTO', 'Seleccione tipo descuento', '');

        $array_nivel_pc = $this->pc_array_nivel_cuentas_contable($empresa_id, $anio_defecto);
        $combo_nivel_pc = $this->gn_generacion_combo_array('Seleccione nivel', '', $array_nivel_pc);

        $array_cuenta = $this->pc_array_nro_cuentas_nombre_xnivel($empresa_id, '6', $anio_defecto);
        $combo_cuenta = $this->gn_generacion_combo_array('Seleccione cuenta contable', '', $array_cuenta);

        $combo_partida = $this->gn_generacion_combo_categoria('CONTABILIDAD_PARTIDA', 'Seleccione partida', '');
        $combo_tipo_igv = $this->gn_generacion_combo_categoria('CONTABILIDAD_IGV', 'Seleccione tipo igv', '');
        $combo_porc_tipo_igv = array('' => 'Seleccione porcentaje', '0' => '0%', '10' => '10%', '10.5' => '10.5%', '18' => '18%');
        $combo_tipo_ivap = $this->gn_generacion_combo_categoria('CONTABILIDAD_IVAP', 'Seleccione tipo ivap', '');
        $combo_porc_tipo_ivap = array('' => 'Seleccione porcentaje', '0' => '0%', '4' => '4%');
        $combo_activo = array('1' => 'ACTIVO', '0' => 'ELIMINAR');

        $funcion = $this;

        View::share('titulo', 'Conciliación Operaciones Caja Banco');

        return View::make('reporte/conciliacionoperacioncajabanco', [
            'fechainicio' => $fechainicio,
            'fechafin' => $fechafin,
            'combo_centro' => $combo_centro,
            'combo_caja_banco' => $combo_caja_banco,
            'combo_cuenta_contable' => $combo_cuenta_contable,
            'idopcion' => $idopcion,
            'funcion' => $funcion,
            'array_anio' => $array_anio,
            'array_periodo' => $array_periodo,
            'combo_moneda_asiento' => $combo_moneda_asiento,
            'combo_tipo_asiento' => $combo_tipo_asiento,
            'combo_tipo_documento' => $combo_tipo_documento,
            'combo_tipo_documento_ref' => $combo_tipo_documento,
            'combo_tipo_descuento' => $combo_tipo_descuento,
            'combo_descuento' => $combo_tipo_descuento,
            'combo_nivel_pc' => $combo_nivel_pc,
            'combo_cuenta' => $combo_cuenta,
            'combo_partida' => $combo_partida,
            'combo_tipo_igv' => $combo_tipo_igv,
            'combo_porc_tipo_igv' => $combo_porc_tipo_igv,
            'combo_tipo_ivap' => $combo_tipo_ivap,
            'combo_porc_tipo_ivap' => $combo_porc_tipo_ivap,
            'combo_activo' => $combo_activo,
        ]);
    }

    public function actionAjaxBuscarConciliacionOperacionCajaBanco(Request $request)
    {
        set_time_limit(0);
        ini_set("memory_limit", -1);
        ini_set('max_execution_time', 0);

        $empresa = Session::get('empresas_meta')->COD_EMPR;
        $periodo_ini = $request['fechainicio'];
        $periodo_fin = $request['fechafin'];
        $cod_centro = $request['cod_centro'] ?? '';
        $cod_concepto_cuenta = $request['cod_caja_banco'] ?? '';
        $txt_referencia = $request['txt_referencia'] ?? '';
        $idopcion = $request['idopcion'];
        $tipo_vista = $request['tipo_vista'] ?? 'operativo_vs_contable';

        if ($tipo_vista === 'comparativo_balance_vs_osiris') {
            $data_comparativo = $this->get_data_comparativo_balance_vs_osiris(
                $empresa, $periodo_ini, $periodo_fin, $cod_centro, $txt_referencia, $cod_concepto_cuenta
            );

            return View::make('reporte/ajax/alistacomparativobalanceosiris', [
                'cuentas_comparativo' => $data_comparativo['cuentas_comparativo'],
                'lista_todas_cajas' => $data_comparativo['lista_todas_cajas'],
                'totales' => $data_comparativo['totales'],
                'anio' => $data_comparativo['anio'],
                'mes_ini' => $data_comparativo['mes_ini'],
                'mes_fin' => $data_comparativo['mes_fin'],
                'fechainicio' => $periodo_ini,
                'fechafin' => $periodo_fin,
                'idopcion' => $idopcion,
                'ajax' => true
            ]);
        }

        if ($tipo_vista === 'contable_vs_operativo') {
            $listadatos = DB::connection('sqlsrv')->select(
                "SET NOCOUNT ON; EXEC WEB.SP_GESTION_CONCILIACION_CONTABLE_VS_OPERATIVO 
                    @COD_EMPR = ?, 
                    @PERIODO_INI = ?, 
                    @PERIODO_FIN = ?, 
                    @COD_CENTRO = ?, 
                    @COD_CONCEPTO_CUENTA = ?, 
                    @TXT_REFERENCIA = ?",
                [$empresa, $periodo_ini, $periodo_fin, $cod_centro, $cod_concepto_cuenta, $txt_referencia]
            );

            return View::make('reporte/ajax/alinstaconciliacioncontableoperativo', [
                'listadatos' => $listadatos,
                'idopcion' => $idopcion,
                'ajax' => true
            ]);
        }

        $listadatos = DB::connection('sqlsrv')->select(
            "SET NOCOUNT ON; EXEC WEB.SP_GESTION_CONCILIACION_OPERACION_CAJA_BANCO 
                @COD_EMPR = ?, 
                @PERIODO_INI = ?, 
                @PERIODO_FIN = ?, 
                @COD_CENTRO = ?, 
                @COD_CONCEPTO_CUENTA = ?, 
                @TXT_REFERENCIA = ?",
            [$empresa, $periodo_ini, $periodo_fin, $cod_centro, $cod_concepto_cuenta, $txt_referencia]
        );

        return View::make('reporte/ajax/alinstaconciliacionoperacioncajabanco', [
            'listadatos' => $listadatos,
            'idopcion' => $idopcion,
            'ajax' => true
        ]);
    }

    public function actionDescargarConciliacionOperacionCajaBancoExcel(Request $request)
    {
        set_time_limit(0);
        ini_set("memory_limit", -1);
        ini_set('max_execution_time', 0);
        error_reporting(E_ALL ^ E_NOTICE);

        $empresa = Session::get('empresas_meta')->COD_EMPR;
        $periodo_ini = $request['fechainicio'];
        $periodo_fin = $request['fechafin'];
        $cod_centro = $request['cod_centro'] ?? '';
        $cod_concepto_cuenta = $request['cod_caja_banco'] ?? '';
        $txt_referencia = $request['txt_referencia'] ?? '';
        $tipo_vista = $request['tipo_vista'] ?? 'operativo_vs_contable';

        if ($tipo_vista === 'comparativo_balance_vs_osiris') {
            $data_comparativo = $this->get_data_comparativo_balance_vs_osiris(
                $empresa, $periodo_ini, $periodo_fin, $cod_centro, $txt_referencia, $cod_concepto_cuenta
            );

            $cuentas_comparativo = $data_comparativo['cuentas_comparativo'];
            $lista_todas_cajas   = $data_comparativo['lista_todas_cajas'];
            $totales             = $data_comparativo['totales'];
            $titulo = 'COMPARATIVO_BALANCE_VS_OSIRIS_' . Session::get('empresas_meta')->NOM_EMPR;

            return Excel::create($titulo, function ($excel) use (
                $cuentas_comparativo, 
                $lista_todas_cajas, 
                $totales, 
                $titulo
            ) {
                $excel->sheet('Resumen Cuentas Contables', function ($sheet) use ($cuentas_comparativo, $totales, $titulo) {
                    $sheet->loadView('reporte/excel/listacomparativobalancecuentas')
                        ->with('cuentas_comparativo', $cuentas_comparativo)
                        ->with('totales', $totales)
                        ->with('titulo', $titulo . ' - RESUMEN CUENTAS CONTABLES');
                });

                $excel->sheet('Todas las Cajas y Bancos', function ($sheet) use ($lista_todas_cajas, $totales, $titulo) {
                    $sheet->loadView('reporte/excel/listacomparativobalancecajas')
                        ->with('lista_todas_cajas', $lista_todas_cajas)
                        ->with('totales', $totales)
                        ->with('titulo', $titulo . ' - TODAS LAS CAJAS Y BANCOS');
                });
            })->export('xls');
        }

        if ($tipo_vista === 'contable_vs_operativo') {
            $listadatos = DB::connection('sqlsrv')->select(
                "SET NOCOUNT ON; EXEC WEB.SP_GESTION_CONCILIACION_CONTABLE_VS_OPERATIVO 
                    @COD_EMPR = ?, 
                    @PERIODO_INI = ?, 
                    @PERIODO_FIN = ?, 
                    @COD_CENTRO = ?, 
                    @COD_CONCEPTO_CUENTA = ?, 
                    @TXT_REFERENCIA = ?",
                [$empresa, $periodo_ini, $periodo_fin, $cod_centro, $cod_concepto_cuenta, $txt_referencia]
            );

            $lista_cuadrados = [];
            $lista_asiento_de_mas = [];
            $lista_sin_operativo = [];
            $lista_op_anulada = [];
            $lista_monto_difiere = [];
            $lista_fecha_cruzada = [];

            foreach ($listadatos as $item) {
                $est = $item->ESTADO_CONCILIACION ?? 'CUADRADO';
                if ($est === 'CUADRADO' || $est === 'MULTIASIENTO_CUADRADO' || $est === 'APERTURA') {
                    $lista_cuadrados[] = $item;
                } elseif ($est === 'ASIENTO_DE_MAS') {
                    $lista_asiento_de_mas[] = $item;
                } elseif ($est === 'SIN_OPERATIVO') {
                    $lista_sin_operativo[] = $item;
                } elseif ($est === 'OP_ANULADA') {
                    $lista_op_anulada[] = $item;
                } elseif ($est === 'MONTO_DIFIERE') {
                    $lista_monto_difiere[] = $item;
                } elseif ($est === 'FECHA_CRUZADA') {
                    $lista_fecha_cruzada[] = $item;
                }
            }

            $titulo = 'CONCILIACION_CONTABLE_VS_OPERATIVO_' . Session::get('empresas_meta')->NOM_EMPR;

            return Excel::create($titulo, function ($excel) use (
                $listadatos, 
                $lista_cuadrados, 
                $lista_asiento_de_mas, 
                $lista_sin_operativo, 
                $lista_op_anulada, 
                $lista_monto_difiere, 
                $lista_fecha_cruzada, 
                $titulo
            ) {
                $excel->sheet('Todos los Asientos', function ($sheet) use ($listadatos, $titulo) {
                    $sheet->loadView('reporte/excel/listaconciliacioncontableoperativo')
                        ->with('listadatos', $listadatos)
                        ->with('titulo', $titulo . ' - TODOS LOS ASIENTOS');
                });

                $excel->sheet('Cuadrados', function ($sheet) use ($lista_cuadrados, $titulo) {
                    $sheet->loadView('reporte/excel/listaconciliacioncontableoperativo')
                        ->with('listadatos', $lista_cuadrados)
                        ->with('titulo', $titulo . ' - CUADRADOS');
                });

                $excel->sheet('Asientos de Mas', function ($sheet) use ($lista_asiento_de_mas, $titulo) {
                    $sheet->loadView('reporte/excel/listaconciliacioncontableoperativo')
                        ->with('listadatos', $lista_asiento_de_mas)
                        ->with('titulo', $titulo . ' - ASIENTOS DE MAS / DUPLICADOS');
                });

                $excel->sheet('Sin Op Osiris', function ($sheet) use ($lista_sin_operativo, $titulo) {
                    $sheet->loadView('reporte/excel/listaconciliacioncontableoperativo')
                        ->with('listadatos', $lista_sin_operativo)
                        ->with('titulo', $titulo . ' - SIN OPERATIVO OSIRIS (DIRECTOS)');
                });

                $excel->sheet('Op Anulada Osiris', function ($sheet) use ($lista_op_anulada, $titulo) {
                    $sheet->loadView('reporte/excel/listaconciliacioncontableoperativo')
                        ->with('listadatos', $lista_op_anulada)
                        ->with('titulo', $titulo . ' - OPERACION ANULADA EN OSIRIS');
                });

                $excel->sheet('Monto Difiere', function ($sheet) use ($lista_monto_difiere, $titulo) {
                    $sheet->loadView('reporte/excel/listaconciliacioncontableoperativo')
                        ->with('listadatos', $lista_monto_difiere)
                        ->with('titulo', $titulo . ' - MONTO DIFIERE');
                });

                if (count($lista_fecha_cruzada) > 0) {
                    $excel->sheet('Fecha Cruzada', function ($sheet) use ($lista_fecha_cruzada, $titulo) {
                        $sheet->loadView('reporte/excel/listaconciliacioncontableoperativo')
                            ->with('listadatos', $lista_fecha_cruzada)
                            ->with('titulo', $titulo . ' - FECHA CRUZADA');
                    });
                }
            })->export('xls');
        }

        $listadatos = DB::connection('sqlsrv')->select(
            "SET NOCOUNT ON; EXEC WEB.SP_GESTION_CONCILIACION_OPERACION_CAJA_BANCO 
                @COD_EMPR = ?, 
                @PERIODO_INI = ?, 
                @PERIODO_FIN = ?, 
                @COD_CENTRO = ?, 
                @COD_CONCEPTO_CUENTA = ?, 
                @TXT_REFERENCIA = ?",
            [$empresa, $periodo_ini, $periodo_fin, $cod_centro, $cod_concepto_cuenta, $txt_referencia]
        );

        $lista_sin_saldo = [];
        $lista_no_concuerda = [];
        $lista_sin_asiento = [];
        $lista_asiento_sin_op = [];

        foreach ($listadatos as $item) {
            $can_ingreso = (float)$item->CAN_INGRESO;
            $can_egreso  = (float)$item->CAN_EGRESO;
            $ingreso     = (float)$item->ingreso;
            $egreso      = (float)$item->egreso;
            $saldo_i     = (float)$item->saldo_i;
            $saldo_e     = (float)$item->saldo_e;
            $tipo        = $item->TIPO ?? '';

            $has_op = (abs($can_ingreso) > 0.0001 || abs($can_egreso) > 0.0001);
            $has_asiento = (abs($ingreso) > 0.0001 || abs($egreso) > 0.0001);

            // 1. Asientos directos sin operativo Osiris
            if ($tipo === 'ASIENTO_SIN_OP') {
                $lista_asiento_sin_op[] = $item;
            }
            // 2. Saldo en Cero (Cuadrados con asiento o apertura)
            elseif (abs($saldo_i) < 0.0001 && abs($saldo_e) < 0.0001 && ($has_asiento || $tipo === 'SINICIAL')) {
                $lista_sin_saldo[] = $item;
            }
            // 3. Operativo con asiento pero montos difieren
            elseif ($has_op && $has_asiento && (abs($can_ingreso - $ingreso) > 0.0001 || abs($can_egreso - $egreso) > 0.0001)) {
                $lista_no_concuerda[] = $item;
            }
            // 4. Operativo sin asiento generado
            elseif ($has_op && !$has_asiento && $tipo !== 'SINICIAL') {
                $lista_sin_asiento[] = $item;
            }
        }

        $titulo = 'CONCILIACION_OPERACIONES_CAJA_BANCO_' . Session::get('empresas_meta')->NOM_EMPR;

        return Excel::create($titulo, function ($excel) use ($listadatos, $lista_sin_saldo, $lista_no_concuerda, $lista_sin_asiento, $lista_asiento_sin_op, $titulo) {
            $excel->sheet('Todos', function ($sheet) use ($listadatos, $titulo) {
                $sheet->loadView('reporte/excel/listaconciliacionoperacioncajabanco')
                    ->with('listadatos', $listadatos)
                    ->with('titulo', $titulo . ' - TODOS');
            });

            $excel->sheet('Saldo en Cero', function ($sheet) use ($lista_sin_saldo, $titulo) {
                $sheet->loadView('reporte/excel/listaconciliacionoperacioncajabanco')
                    ->with('listadatos', $lista_sin_saldo)
                    ->with('titulo', $titulo . ' - SALDO EN CERO (CUADRADOS)');
            });

            $excel->sheet('No Concuerda', function ($sheet) use ($lista_no_concuerda, $titulo) {
                $sheet->loadView('reporte/excel/listaconciliacionoperacioncajabanco')
                    ->with('listadatos', $lista_no_concuerda)
                    ->with('titulo', $titulo . ' - OP VS ASIENTO NO CONCUERDA');
            });

            $excel->sheet('Sin Asiento', function ($sheet) use ($lista_sin_asiento, $titulo) {
                $sheet->loadView('reporte/excel/listaconciliacionoperacioncajabanco')
                    ->with('listadatos', $lista_sin_asiento)
                    ->with('titulo', $titulo . ' - OP SIN ASIENTO GENERADO');
            });

            $excel->sheet('Asientos Sin Op', function ($sheet) use ($lista_asiento_sin_op, $titulo) {
                $sheet->loadView('reporte/excel/listaconciliacionoperacioncajabanco')
                    ->with('listadatos', $lista_asiento_sin_op)
                    ->with('titulo', $titulo . ' - ASIENTOS SIN OPERATIVO OSIRIS');
            });
        })->export('xls');
    }

    public function get_data_comparativo_balance_vs_osiris($empresa, $fechainicio, $fechafin, $cod_centro = '', $txt_referencia = '', $cod_caja_banco = '')
    {
        $anio = date('Y', strtotime($fechainicio));
        $mes_ini = (string)(int)date('m', strtotime($fechainicio));
        $mes_fin = (string)(int)date('m', strtotime($fechafin));

        // 1. Balance de Comprobación Cuentas 10
        $stmt = DB::connection('sqlsrv')->getPdo()->prepare("
            SET NOCOUNT ON;
            EXEC WEB.CONSULTAR_BALANCE_GENERAL_PRUEBA 
                @COD_ANIO = ?,
                @COD_EMPRESA = ?,
                @COD_PERIODO_INI = ?,
                @COD_PERIODO_FIN = ?,
                @ENVIO = 'D'
        ");
        $stmt->execute([$anio, $empresa, $mes_ini, $mes_fin]);
        $bc_rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        $bc_map = [];
        foreach ($bc_rows as $r) {
            $cuenta = trim($r['TXT_CUENTA_CONTABLE'] ?? '');
            if ((strpos($cuenta, '10') === 0 || strpos($cuenta, '4699') === 0) && strlen($cuenta) >= 6) {
                $bc_map[$cuenta] = [
                    'cuenta' => $cuenta,
                    'nombre' => trim($r['nombre'] ?? ''),
                    's_ini_a' => (float)($r['SALDO_INICIAL_ACREEDOR'] ?? 0),
                    's_ini_d' => (float)($r['SALDO_INCIAL_DEUDOR'] ?? 0),
                    'sum_debe' => (float)($r['SUMAS_DEBE'] ?? 0),
                    'sum_haber' => (float)($r['SUMAS_HABER'] ?? 0),
                    's_fin_d' => (float)($r['SALDO_FINAL_DEUDOR'] ?? 0),
                    's_fin_a' => (float)($r['SALDO_FINAL_ACREEDOR'] ?? 0),
                    'saldo_neto' => (float)($r['SALDO_FINAL_DEUDOR'] ?? 0) - (float)($r['SALDO_FINAL_ACREEDOR'] ?? 0),
                ];
            }
        }

        // 2. Saldos Iniciales Osiris (< fechainicio)
        $params_ini = [$empresa, $fechainicio];
        $where_centro_ini = '';
        if (!empty($cod_centro)) {
            $where_centro_ini = " AND COD_CENTRO = ? ";
            $params_ini[] = $cod_centro;
        }

        $oc_sinicial = DB::select("
            SELECT 
                COD_CAJA_BANCO,
                SUM(CAN_DEBE_MN) AS ini_debe_mn,
                SUM(CAN_HABER_MN) AS ini_haber_mn,
                SUM(CAN_DEBE_ME) AS ini_debe_me,
                SUM(CAN_HABER_ME) AS ini_haber_me
            FROM TES.OPERACION_CAJA (NOLOCK)
            WHERE COD_ESTADO = 1
              AND COD_CATEGORIA_ESTADO NOT IN ('EOC0000000000004')
              AND COD_EMPR = ?
              AND FEC_MOVIMIENTO_CAJABANCO < ?
              $where_centro_ini
            GROUP BY COD_CAJA_BANCO
        ", $params_ini);

        $oc_ini_map = [];
        foreach ($oc_sinicial as $row) {
            $oc_ini_map[trim($row->COD_CAJA_BANCO)] = $row;
        }

        // 3. Movimientos Periodo Osiris (fechainicio a fechafin)
        $params_per = [$empresa, $fechainicio, $fechafin];
        $where_centro_per = '';
        if (!empty($cod_centro)) {
            $where_centro_per = " AND COD_CENTRO = ? ";
            $params_per[] = $cod_centro;
        }

        $oc_periodo = DB::select("
            SELECT 
                COD_CAJA_BANCO,
                SUM(CAN_DEBE_MN) AS per_debe_mn,
                SUM(CAN_HABER_MN) AS per_haber_mn,
                SUM(CAN_DEBE_ME) AS per_debe_me,
                SUM(CAN_HABER_ME) AS per_haber_me
            FROM TES.OPERACION_CAJA (NOLOCK)
            WHERE COD_ESTADO = 1
              AND COD_CATEGORIA_ESTADO NOT IN ('EOC0000000000004')
              AND COD_EMPR = ?
              AND FEC_MOVIMIENTO_CAJABANCO BETWEEN ? AND ?
              $where_centro_per
            GROUP BY COD_CAJA_BANCO
        ", $params_per);

        $oc_per_map = [];
        foreach ($oc_periodo as $row) {
            $oc_per_map[trim($row->COD_CAJA_BANCO)] = $row;
        }

        // 4. Catálogo de Cajas y Bancos
        $params_cb = [$empresa];
        $where_cb = '';
        if (!empty($cod_caja_banco)) {
            $where_cb .= " AND COD_CAJA_BANCO = ? ";
            $params_cb[] = $cod_caja_banco;
        }
        if (!empty($txt_referencia)) {
            $where_cb .= " AND TXT_REFERENCIA LIKE ? ";
            $params_cb[] = '%' . $txt_referencia . '%';
        }

        $cajas_bancos = DB::select("
            SELECT 
                CB.COD_CAJA_BANCO,
                COALESCE(NULLIF(RTRIM(CC.nro_cuenta), ''), RTRIM(CB.TXT_REFERENCIA)) as TXT_REFERENCIA,
                CB.TXT_BANCO,
                CB.TXT_CAJA_BANCO,
                CB.COD_CATEGORIA_MONEDA,
                CB.TXT_CATEGORIA_MONEDA,
                CB.IND_CAJA,
                CB.IND_BANCO,
                CB.TXT_NRO_CCI,
                CB.COD_ESTADO
            FROM TES.CAJA_BANCO CB (NOLOCK)
            LEFT JOIN WEB.cuentacontables CC (NOLOCK) ON CC.id = CB.TXT_TIPO_REFERENCIA
            WHERE CB.COD_EMPR = ? AND CB.COD_ESTADO = 1
            $where_cb
            ORDER BY TXT_REFERENCIA, CB.TXT_BANCO, CB.TXT_CAJA_BANCO
        ", $params_cb);

        // 5. Procesamiento estructurado
        $cuentas_comparativo = [];
        $lista_todas_cajas = [];

        $kpi_cajas_cuadradas = 0;
        $kpi_cajas_descuadradas = 0;

        foreach ($cajas_bancos as $cb) {
            $cod_cb = trim($cb->COD_CAJA_BANCO);
            $cuenta = trim($cb->TXT_REFERENCIA) ?: 'SIN_CUENTA';
            $mon = trim($cb->TXT_CATEGORIA_MONEDA);
            $is_dolar = ($mon === 'DOLARES');
            
            $ini_row = $oc_ini_map[$cod_cb] ?? null;
            $per_row = $oc_per_map[$cod_cb] ?? null;
            
            $ini_d_mn = $ini_row ? (float)$ini_row->ini_debe_mn : 0.0;
            $ini_h_mn = $ini_row ? (float)$ini_row->ini_haber_mn : 0.0;
            $s_ini_osiris_mn = $ini_d_mn - $ini_h_mn;

            $ini_d_me = $ini_row ? (float)$ini_row->ini_debe_me : 0.0;
            $ini_h_me = $ini_row ? (float)$ini_row->ini_haber_me : 0.0;
            $s_ini_osiris_me = $ini_d_me - $ini_h_me;
            
            $per_d_mn = $per_row ? (float)$per_row->per_debe_mn : 0.0;
            $per_h_mn = $per_row ? (float)$per_row->per_haber_mn : 0.0;
            $s_per_osiris_mn = $per_d_mn - $per_h_mn;

            $per_d_me = $per_row ? (float)$per_row->per_debe_me : 0.0;
            $per_h_me = $per_row ? (float)$per_row->per_haber_me : 0.0;
            $s_per_osiris_me = $per_d_me - $per_h_me;

            $s_fin_osiris_mn = $s_ini_osiris_mn + $s_per_osiris_mn;
            $s_fin_osiris_me = $s_ini_osiris_me + $s_per_osiris_me;

            $bc_info = $bc_map[$cuenta] ?? null;
            $s_balance_cuenta = $bc_info ? $bc_info['saldo_neto'] : 0.0;

            $item_caja = [
                'cod_caja_banco' => $cod_cb,
                'cuenta_contable' => $cuenta,
                'nombre_banco' => trim($cb->TXT_BANCO),
                'nombre_caja' => trim($cb->TXT_CAJA_BANCO),
                'nro_cci' => trim($cb->TXT_NRO_CCI),
                'tipo' => $cb->IND_BANCO ? 'BANCO' : 'CAJA',
                'moneda' => $mon,
                'is_dolar' => $is_dolar,
                's_ini_osiris_mn' => $s_ini_osiris_mn,
                'per_debe_mn' => $per_d_mn,
                'per_haber_mn' => $per_h_mn,
                's_fin_osiris_mn' => $s_fin_osiris_mn,
                's_ini_osiris_me' => $s_ini_osiris_me,
                'per_debe_me' => $per_d_me,
                'per_haber_me' => $per_h_me,
                's_fin_osiris_me' => $s_fin_osiris_me,
                's_balance_cuenta' => $s_balance_cuenta,
                'diff_individual' => $s_balance_cuenta - $s_fin_osiris_mn,
                'estado_individual' => abs($s_balance_cuenta - $s_fin_osiris_mn) < 0.01 ? 'CUADRADO' : 'DESCUADRE',
            ];

            $lista_todas_cajas[] = $item_caja;

            if (!isset($cuentas_comparativo[$cuenta])) {
                $cuentas_comparativo[$cuenta] = [
                    'cuenta' => $cuenta,
                    'nombre_cuenta' => $bc_info ? $bc_info['nombre'] : ($cuenta === 'SIN_CUENTA' ? 'CAJAS/BANCOS SIN CUENTA ASIGNADA' : 'CUENTA NO ENCONTRADA EN BALANCE'),
                    's_ini_contable' => $bc_info ? ($bc_info['s_ini_d'] - $bc_info['s_ini_a']) : 0.0,
                    'debe_contable' => $bc_info ? $bc_info['sum_debe'] : 0.0,
                    'haber_contable' => $bc_info ? $bc_info['sum_haber'] : 0.0,
                    's_fin_contable' => $s_balance_cuenta,
                    'cajas' => [],
                    'tot_osiris_mn' => 0.0,
                    'tot_osiris_me' => 0.0,
                    'tot_ini_osiris_mn' => 0.0,
                    'tot_debe_osiris_mn' => 0.0,
                    'tot_haber_osiris_mn' => 0.0,
                ];
            }

            $cuentas_comparativo[$cuenta]['cajas'][] = $item_caja;
            $cuentas_comparativo[$cuenta]['tot_osiris_mn'] += $s_fin_osiris_mn;
            $cuentas_comparativo[$cuenta]['tot_osiris_me'] += $s_fin_osiris_me;
            $cuentas_comparativo[$cuenta]['tot_ini_osiris_mn'] += $s_ini_osiris_mn;
            $cuentas_comparativo[$cuenta]['tot_debe_osiris_mn'] += $per_d_mn;
            $cuentas_comparativo[$cuenta]['tot_haber_osiris_mn'] += $per_h_mn;

            if (abs($item_caja['diff_individual']) < 0.01) {
                $kpi_cajas_cuadradas++;
            } else {
                $kpi_cajas_descuadradas++;
            }
        }

        // Agregar cuentas de Balance que no tienen Caja asociada en Osiris (si no se filtró por caja específica)
        if (empty($cod_caja_banco)) {
            foreach ($bc_map as $cta => $info) {
                if (!empty($txt_referencia) && strpos($cta, $txt_referencia) === false) {
                    continue;
                }
                if (!isset($cuentas_comparativo[$cta])) {
                    $cuentas_comparativo[$cta] = [
                        'cuenta' => $cta,
                        'nombre_cuenta' => $info['nombre'],
                        's_ini_contable' => ($info['s_ini_d'] - $info['s_ini_a']),
                        'debe_contable' => $info['sum_debe'],
                        'haber_contable' => $info['sum_haber'],
                        's_fin_contable' => $info['saldo_neto'],
                        'cajas' => [],
                        'tot_osiris_mn' => 0.0,
                        'tot_osiris_me' => 0.0,
                        'tot_ini_osiris_mn' => 0.0,
                        'tot_debe_osiris_mn' => 0.0,
                        'tot_haber_osiris_mn' => 0.0,
                    ];
                }
            }
        }

        ksort($cuentas_comparativo);

        $kpi_tot_balance = 0.0;
        $kpi_tot_osiris = 0.0;
        $kpi_cuentas_cuadradas = 0;
        $kpi_cuentas_descuadradas = 0;

        foreach ($cuentas_comparativo as $cta => &$data) {
            $diff = $data['s_fin_contable'] - $data['tot_osiris_mn'];
            $data['diferencia'] = $diff;
            $data['estado'] = abs($diff) < 0.01 ? 'CUADRADO' : 'DESCUADRE';

            $kpi_tot_balance += $data['s_fin_contable'];
            $kpi_tot_osiris += $data['tot_osiris_mn'];

            if ($data['estado'] === 'CUADRADO') {
                $kpi_cuentas_cuadradas++;
            } else {
                $kpi_cuentas_descuadradas++;
            }
        }

        return [
            'cuentas_comparativo' => $cuentas_comparativo,
            'lista_todas_cajas' => $lista_todas_cajas,
            'totales' => [
                'tot_balance' => $kpi_tot_balance,
                'tot_osiris' => $kpi_tot_osiris,
                'tot_diferencia' => $kpi_tot_balance - $kpi_tot_osiris,
                'cuentas_cuadradas' => $kpi_cuentas_cuadradas,
                'cuentas_descuadradas' => $kpi_cuentas_descuadradas,
                'cajas_cuadradas' => $kpi_cajas_cuadradas,
                'cajas_descuadradas' => $kpi_cajas_descuadradas,
                'total_cajas' => count($lista_todas_cajas),
                'total_cuentas' => count($cuentas_comparativo),
            ],
            'anio' => $anio,
            'mes_ini' => $mes_ini,
            'mes_fin' => $mes_fin,
        ];
    }

    public function actionAjaxComboCajaBancoXReferencia(Request $request)
    {
        $txt_referencia = $request['txt_referencia'] ?? '';
        $empresa_id = Session::get('empresas_meta')->COD_EMPR;

        $query = TESCajaBanco::where('COD_EMPR', '=', $empresa_id)
            ->where('COD_ESTADO', '=', 1);

        if (!empty($txt_referencia)) {
            $query->where('TXT_REFERENCIA', '=', $txt_referencia);
        }

        $cajas_bancos = $query->orderBy('TXT_BANCO', 'ASC')->orderBy('TXT_CAJA_BANCO', 'ASC')->get();
        $combo_caja_banco = ['' => 'TODOS'];
        foreach ($cajas_bancos as $cb) {
            $nombre_banco = trim($cb->TXT_BANCO);
            $nombre_caja = trim($cb->TXT_CAJA_BANCO);
            $label = (!empty($nombre_banco) ? $nombre_banco . ' - ' : '') . $nombre_caja;
            $combo_caja_banco[$cb->COD_CAJA_BANCO] = $label;
        }

        return View::make('general/combo/cajabancoreferencia', [
            'combo_caja_banco' => $combo_caja_banco,
            'ajax' => true
        ]);
    }

    public function actionAjaxDetalleOperacionCajaBanco(Request $request)
    {
        $cod_operacion = $request['cod_operacion'] ?? '';

        // 1. Operativo: TES.OPERACION_CAJA
        $operativo = DB::table('TES.OPERACION_CAJA as OC')
            ->leftJoin('TES.CAJA_BANCO as CC', function($join) {
                $join->on('CC.COD_EMPR', '=', 'OC.COD_EMPR')
                     ->on('CC.COD_CAJA_BANCO', '=', 'OC.COD_CAJA_BANCO');
            })
            ->leftJoin('CMP.CATEGORIA as CA', 'CA.COD_CATEGORIA', '=', 'OC.COD_CATEGORIA_OPERACION_ORIGEN')
            ->where('OC.COD_OPERACION_CAJA', $cod_operacion)
            ->select(
                'OC.*',
                'CC.TXT_BANCO',
                'CC.TXT_CAJA_BANCO',
                'CC.TXT_REFERENCIA as CUENTA_CONTABLE',
                'CA.NOM_CATEGORIA as OPERACION_ORIGEN'
            )
            ->first();

        // 1b. CON.ASIENTO (if linked)
        $con_asientos = [];
        if ($operativo && !empty($operativo->COD_ASIENTO)) {
            $con_asientos = DB::table('CON.ASIENTO as CA')
                ->leftJoin('CON.ASIENTO_MOVIMIENTO as CAM', 'CAM.COD_ASIENTO', '=', 'CA.COD_ASIENTO')
                ->where('CA.COD_ASIENTO', $operativo->COD_ASIENTO)
                ->select(
                    'CA.NRO_ASIENTO',
                    'CA.TXT_GLOSA as GLOSA_ASIENTO',
                    'CAM.TXT_TIPO_REFERENCIA',
                    'CAM.TXT_REFERENCIA',
                    'CAM.TXT_CUENTA_CONTABLE',
                    'CAM.TXT_GLOSA as GLOSA_MOV',
                    'CAM.CAN_DEBE_MN',
                    'CAM.CAN_HABER_MN',
                    'CAM.CAN_DEBE_ME',
                    'CAM.CAN_HABER_ME'
                )
                ->get();
        }

        // 2. Contable: WEB.asientos & WEB.asientomovimientos
        $web_asientos = DB::table('WEB.asientos as ast')
            ->where('ast.TXT_REFERENCIA', $cod_operacion)
            ->where('ast.COD_ESTADO', 1)
            ->select('ast.COD_ASIENTO', 'ast.NRO_ASIENTO', 'ast.FEC_ASIENTO', 'ast.TXT_GLOSA', 'ast.CAN_TOTAL_DEBE', 'ast.CAN_TOTAL_HABER')
            ->get();

        if (count($web_asientos) === 0) {
            $web_asientos = DB::table('WEB.asientos as ast')
                ->where('ast.COD_ASIENTO', $cod_operacion)
                ->where('ast.COD_ESTADO', 1)
                ->select('ast.COD_ASIENTO', 'ast.NRO_ASIENTO', 'ast.FEC_ASIENTO', 'ast.TXT_GLOSA', 'ast.CAN_TOTAL_DEBE', 'ast.CAN_TOTAL_HABER')
                ->get();
        }

        $web_asientos_detalle = [];
        foreach ($web_asientos as $ast) {
            $movimientos = DB::table('WEB.asientomovimientos as astmov')
                ->where('astmov.COD_ASIENTO', $ast->COD_ASIENTO)
                ->where('astmov.COD_ESTADO', 1)
                ->select('astmov.*')
                ->get();

            $web_asientos_detalle[] = (object)[
                'cabecera' => $ast,
                'movimientos' => $movimientos
            ];
        }

        return View::make('reporte/modal/detalleoperacioncajabanco', [
            'cod_operacion' => $cod_operacion,
            'operativo' => $operativo,
            'con_asientos' => $con_asientos,
            'web_asientos_detalle' => $web_asientos_detalle,
            'ajax' => true
        ]);
    }

    public function actionAjaxFormularioEditarAsientoContable(Request $request)
    {
        $cod_asiento = $request['cod_asiento'] ?? '';
        $empresa_id = Session::get('empresas_meta')->COD_EMPR;

        $asiento = DB::table('WEB.asientos')
            ->where('COD_ASIENTO', $cod_asiento)
            ->first();

        $movimientos = DB::table('WEB.asientomovimientos')
            ->where('COD_ASIENTO', $cod_asiento)
            ->where('COD_ESTADO', 1)
            ->orderBy('NRO_LINEA', 'asc')
            ->get();

        $anio = $asiento ? date('Y', strtotime($asiento->FEC_ASIENTO)) : date('Y');

        $cuentas = DB::table('WEB.cuentacontables')
            ->where('empresa_id', $empresa_id)
            ->where('anio', $anio)
            ->where('activo', 1)
            ->select('id', 'nro_cuenta', 'nombre')
            ->orderBy('nro_cuenta', 'asc')
            ->get();

        if (count($cuentas) == 0) {
            $cuentas = DB::table('WEB.cuentacontables')
                ->where('empresa_id', $empresa_id)
                ->where('activo', 1)
                ->select('id', 'nro_cuenta', 'nombre')
                ->orderBy('nro_cuenta', 'asc')
                ->get();
        }

        $empresas = DB::table('STD.EMPRESA')
            ->where(function($q) {
                $q->where('IND_CLIENTE', 1)
                  ->orWhere('IND_PROVEEDOR', 1);
            })
            ->where('COD_ESTADO', 1)
            ->select('COD_EMPR', 'NOM_EMPR', 'NRO_DOCUMENTO')
            ->orderBy('NOM_EMPR', 'asc')
            ->take(500)
            ->get();

        $periodos = DB::table('CON.PERIODO')
            ->where('COD_EMPR', $empresa_id)
            ->where('COD_ESTADO', 1)
            ->select('COD_PERIODO', 'TXT_NOMBRE')
            ->orderBy('COD_PERIODO', 'desc')
            ->get();

        $tipos_asiento = DB::table('CMP.CATEGORIA')
            ->where('TXT_GRUPO', 'TIPO_ASIENTO')
            ->where('COD_ESTADO', 1)
            ->select('COD_CATEGORIA', 'NOM_CATEGORIA')
            ->orderBy('NOM_CATEGORIA', 'asc')
            ->get();

        $tipos_documento = DB::table('CMP.CATEGORIA')
            ->where('TXT_GRUPO', 'TIPO_DOCUMENTO')
            ->where('COD_ESTADO', 1)
            ->select('COD_CATEGORIA', 'NOM_CATEGORIA')
            ->orderBy('NOM_CATEGORIA', 'asc')
            ->get();

        if (count($tipos_documento) == 0) {
            $tipos_documento = DB::table('STD.TIPO_DOCUMENTO')
                ->where('COD_ESTADO', 1)
                ->select('COD_TIPO_DOCUMENTO as COD_CATEGORIA', 'TXT_TIPO_DOCUMENTO as NOM_CATEGORIA')
                ->get();
        }

        $anios = range(date('Y') + 1, 2018);

        $monedas = [
            'MON0000000000001' => 'SOLES',
            'MON0000000000002' => 'DÓLARES'
        ];

        return View::make('reporte/modal/modal_editar_asiento', [
            'asiento' => $asiento,
            'movimientos' => $movimientos,
            'cuentas' => $cuentas,
            'empresas' => $empresas,
            'periodos' => $periodos,
            'tipos_asiento' => $tipos_asiento,
            'tipos_documento' => $tipos_documento,
            'monedas' => $monedas,
            'anios' => $anios,
            'ajax' => true
        ]);
    }

    public function actionAjaxGuardarAsientoContable(Request $request)
    {
        $cod_asiento = $request['cod_asiento'] ?? '';
        $fec_asiento = $request['fec_asiento'] ?? date('Y-m-d');
        $txt_glosa = $request['txt_glosa'] ?? '';
        $cod_periodo = $request['cod_periodo'] ?? '';
        $cod_tipo_asiento = $request['cod_tipo_asiento'] ?? '';
        $cod_moneda = $request['cod_moneda'] ?? 'MON0000000000001';
        $tipo_cambio = (float)($request['tipo_cambio'] ?? 1.0);

        $cod_tipo_documento = $request['cod_tipo_documento'] ?? '';
        $nro_serie = $request['nro_serie'] ?? '';
        $nro_doc = $request['nro_doc'] ?? '';

        $cod_tipo_documento_ref = $request['cod_tipo_documento_ref'] ?? '';
        $nro_serie_ref = $request['nro_serie_ref'] ?? '';
        $nro_doc_ref = $request['nro_doc_ref'] ?? '';

        $movs = $request['movimientos'] ?? [];

        if (empty($cod_asiento)) {
            return response()->json(['valid' => false, 'mensaje' => 'Código de asiento no proporcionado.']);
        }

        $sum_debe_mn = 0; $sum_haber_mn = 0;
        $sum_debe_me = 0; $sum_haber_me = 0;

        foreach ($movs as $m) {
            $sum_debe_mn += (float)($m['can_debe_mn'] ?? 0);
            $sum_haber_mn += (float)($m['can_haber_mn'] ?? 0);
            $sum_debe_me += (float)($m['can_debe_me'] ?? 0);
            $sum_haber_me += (float)($m['can_haber_me'] ?? 0);
        }

        if (abs($sum_debe_mn - $sum_haber_mn) > 0.01) {
            return response()->json([
                'valid' => false,
                'mensaje' => 'El asiento se encuentra descuadrado en Soles. Total Debe: S/. ' . number_format($sum_debe_mn, 2) . ' vs Total Haber: S/. ' . number_format($sum_haber_mn, 2)
            ]);
        }

        $usuario_id = Session::get('usuario')->id ?? 'ADMIN';
        $fecha_actual = date('Y-m-d H:i:s');

        try {
            DB::beginTransaction();

            $update_data = [
                'FEC_ASIENTO' => $fec_asiento,
                'TXT_GLOSA' => $txt_glosa,
                'CAN_TOTAL_DEBE' => $sum_debe_mn,
                'CAN_TOTAL_HABER' => $sum_haber_mn,
                'CAN_TIPO_CAMBIO' => $tipo_cambio,
                'NRO_SERIE' => $nro_serie,
                'NRO_DOC' => $nro_doc,
                'NRO_SERIE_REF' => $nro_serie_ref,
                'NRO_DOC_REF' => $nro_doc_ref,
                'COD_USUARIO_MODIF_AUD' => $usuario_id,
                'FEC_USUARIO_MODIF_AUD' => $fecha_actual
            ];

            if (!empty($cod_periodo)) {
                $update_data['COD_PERIODO'] = $cod_periodo;
            }
            if (!empty($cod_tipo_asiento)) {
                $update_data['COD_CATEGORIA_TIPO_ASIENTO'] = $cod_tipo_asiento;
            }
            if (!empty($cod_moneda)) {
                $update_data['COD_CATEGORIA_MONEDA'] = $cod_moneda;
            }
            if (!empty($cod_tipo_documento)) {
                $update_data['COD_CATEGORIA_TIPO_DOCUMENTO'] = $cod_tipo_documento;
            }
            if (!empty($cod_tipo_documento_ref)) {
                $update_data['COD_CATEGORIA_TIPO_DOCUMENTO_REF'] = $cod_tipo_documento_ref;
            }

            DB::table('WEB.asientos')
                ->where('COD_ASIENTO', $cod_asiento)
                ->update($update_data);

            $original_ast = DB::table('WEB.asientos')->where('COD_ASIENTO', $cod_asiento)->first();

            DB::table('WEB.asientomovimientos')
                ->where('COD_ASIENTO', $cod_asiento)
                ->delete();

            $linea = 1;
            foreach ($movs as $m) {
                $cuenta_txt = trim($m['txt_cuenta_contable'] ?? '');
                if (empty($cuenta_txt)) continue;

                $cuenta_obj = DB::table('WEB.cuentacontables')
                    ->where('nro_cuenta', $cuenta_txt)
                    ->where('empresa_id', $original_ast->COD_EMPR ?? '')
                    ->first();
                $cuenta_id = $cuenta_obj->id ?? $cuenta_txt;

                $cod_mov_id = $cod_asiento . sprintf('%04d', $linea);

                DB::table('WEB.asientomovimientos')->insert([
                    'COD_ASIENTO_MOVIMIENTO' => $cod_mov_id,
                    'COD_EMPR' => $original_ast->COD_EMPR ?? '',
                    'COD_CENTRO' => $original_ast->COD_CENTRO ?? '',
                    'COD_ASIENTO' => $cod_asiento,
                    'COD_CUENTA_CONTABLE' => $cuenta_id,
                    'TXT_CUENTA_CONTABLE' => $cuenta_txt,
                    'TXT_GLOSA' => $m['txt_glosa'] ?? $txt_glosa,
                    'CAN_DEBE_MN' => (float)($m['can_debe_mn'] ?? 0),
                    'CAN_HABER_MN' => (float)($m['can_haber_mn'] ?? 0),
                    'CAN_DEBE_ME' => (float)($m['can_debe_me'] ?? 0),
                    'CAN_HABER_ME' => (float)($m['can_haber_me'] ?? 0),
                    'NRO_LINEA' => $linea,
                    'COD_EMPR_CLI_REF' => $m['cod_empr_cli_ref'] ?? '',
                    'TXT_EMPR_CLI_REF' => $m['txt_empr_cli_ref'] ?? '',
                    'DOCUMENTO_REF' => $m['documento_ref'] ?? '',
                    'TXT_REFERENCIA' => $m['txt_referencia'] ?? '',
                    'COD_USUARIO_CREA_AUD' => $usuario_id,
                    'FEC_USUARIO_CREA_AUD' => $fecha_actual,
                    'COD_USUARIO_MODIF_AUD' => $usuario_id,
                    'FEC_USUARIO_MODIF_AUD' => $fecha_actual,
                    'COD_ESTADO' => 1
                ]);
                $linea++;
            }

            DB::commit();

            return response()->json([
                'valid' => true,
                'mensaje' => 'Asiento contable ' . ($original_ast->NRO_ASIENTO ?? $cod_asiento) . ' actualizado correctamente.',
                'cod_operacion' => $original_ast->TXT_REFERENCIA ?? ''
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'valid' => false,
                'mensaje' => 'Error al actualizar el asiento contable: ' . $e->getMessage()
            ]);
        }
    }

    public function actionAjaxInvertirDebeHaberAsiento(Request $request)
    {
        $cod_asiento = $request['cod_asiento'] ?? '';

        if (empty($cod_asiento)) {
            return response()->json(['valid' => false, 'mensaje' => 'Código de asiento no proporcionado.']);
        }

        $usuario_id = Session::get('usuario')->id ?? 'ADMIN';
        $fecha_actual = date('Ymd H:i:s');

        try {
            DB::beginTransaction();

            $asiento = DB::table('WEB.asientos')
                ->where('COD_ASIENTO', $cod_asiento)
                ->first();

            if (!$asiento) {
                DB::rollBack();
                return response()->json(['valid' => false, 'mensaje' => 'No se encontró el asiento contable solicitado.']);
            }

            $movimientos = DB::table('WEB.asientomovimientos')
                ->where('COD_ASIENTO', $cod_asiento)
                ->where('COD_ESTADO', 1)
                ->get();

            if (count($movimientos) === 0) {
                DB::rollBack();
                return response()->json(['valid' => false, 'mensaje' => 'El asiento no tiene movimientos activos para invertir.']);
            }

            foreach ($movimientos as $mov) {
                $debe_mn  = (float)$mov->CAN_DEBE_MN;
                $haber_mn = (float)$mov->CAN_HABER_MN;
                $debe_me  = (float)$mov->CAN_DEBE_ME;
                $haber_me = (float)$mov->CAN_HABER_ME;

                DB::table('WEB.asientomovimientos')
                    ->where('COD_ASIENTO_MOVIMIENTO', $mov->COD_ASIENTO_MOVIMIENTO)
                    ->update([
                        'CAN_DEBE_MN' => $haber_mn,
                        'CAN_HABER_MN' => $debe_mn,
                        'CAN_DEBE_ME' => $haber_me,
                        'CAN_HABER_ME' => $debe_me,
                        'COD_USUARIO_MODIF_AUD' => $usuario_id,
                        'FEC_USUARIO_MODIF_AUD' => $fecha_actual
                    ]);
            }

            $new_total_debe  = (float)$asiento->CAN_TOTAL_HABER;
            $new_total_haber = (float)$asiento->CAN_TOTAL_DEBE;

            DB::table('WEB.asientos')
                ->where('COD_ASIENTO', $cod_asiento)
                ->update([
                    'CAN_TOTAL_DEBE' => $new_total_debe,
                    'CAN_TOTAL_HABER' => $new_total_haber,
                    'COD_USUARIO_MODIF_AUD' => $usuario_id,
                    'FEC_USUARIO_MODIF_AUD' => $fecha_actual
                ]);

            DB::commit();

            return response()->json([
                'valid' => true,
                'mensaje' => 'Se invirtieron exitosamente las posiciones del Debe y Haber para el asiento Nro. ' . ($asiento->NRO_ASIENTO ?? $cod_asiento) . '.',
                'cod_operacion' => $asiento->TXT_REFERENCIA ?? ''
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'valid' => false,
                'mensaje' => 'Error al invertir posiciones del asiento: ' . $e->getMessage()
            ]);
        }
    }

    public function actionAjaxSincronizarCuentaAsientoOperativo(Request $request)
    {
        $cod_operacion = $request['cod_operacion'] ?? '';
        $cod_asiento_movimiento = $request['cod_asiento_movimiento'] ?? '';

        if (empty($cod_operacion)) {
            return response()->json(['valid' => false, 'mensaje' => 'Código de operación no proporcionado.']);
        }

        $operativo = DB::table('TES.OPERACION_CAJA as OC')
            ->leftJoin('TES.CAJA_BANCO as CC', function($join) {
                $join->on('CC.COD_EMPR', '=', 'OC.COD_EMPR')
                     ->on('CC.COD_CAJA_BANCO', '=', 'OC.COD_CAJA_BANCO');
            })
            ->where('OC.COD_OPERACION_CAJA', $cod_operacion)
            ->select('OC.*', 'CC.TXT_REFERENCIA as CUENTA_OBJETIVO')
            ->first();

        if (!$operativo || empty($operativo->CUENTA_OBJETIVO)) {
            return response()->json(['valid' => false, 'mensaje' => 'No se encontró la cuenta contable de referencia para la operación seleccionada.']);
        }

        $cuenta_objetivo = trim($operativo->CUENTA_OBJETIVO);
        $empresa_id = $operativo->COD_EMPR;

        $asientos = DB::table('WEB.asientos')
            ->where('TXT_REFERENCIA', $cod_operacion)
            ->where('COD_ESTADO', 1)
            ->get();

        if (count($asientos) === 0) {
            return response()->json(['valid' => false, 'mensaje' => 'No se encontraron asientos contables en WEB.asientos para esta operación.']);
        }

        $usuario_id = Session::get('usuario')->id ?? 'ADMIN';
        $fecha_actual = date('Ymd H:i:s');

        try {
            DB::beginTransaction();
            $actualizados = 0;

            foreach ($asientos as $ast) {
                $anio = date('Y', strtotime($ast->FEC_ASIENTO));

                $cuenta_db = DB::table('WEB.cuentacontables')
                    ->where('nro_cuenta', $cuenta_objetivo)
                    ->where('empresa_id', $empresa_id)
                    ->where('anio', $anio)
                    ->where('activo', 1)
                    ->first();

                if (!$cuenta_db) {
                    $cuenta_db = DB::table('WEB.cuentacontables')
                        ->where('nro_cuenta', $cuenta_objetivo)
                        ->where('empresa_id', $empresa_id)
                        ->where('activo', 1)
                        ->first();
                }

                $cuenta_id = $cuenta_db ? $cuenta_db->id : $cuenta_objetivo;

                $query = DB::table('WEB.asientomovimientos')
                    ->where('COD_ASIENTO', $ast->COD_ASIENTO)
                    ->where('COD_ESTADO', 1)
                    ->where('TXT_CUENTA_CONTABLE', 'LIKE', '10%');

                if (!empty($cod_asiento_movimiento)) {
                    $query->where('COD_ASIENTO_MOVIMIENTO', $cod_asiento_movimiento);
                }

                $movs = $query->get();

                foreach ($movs as $m) {
                    if ($m->TXT_CUENTA_CONTABLE !== $cuenta_objetivo || $m->COD_CUENTA_CONTABLE !== $cuenta_id) {
                        DB::table('WEB.asientomovimientos')
                            ->where('COD_ASIENTO_MOVIMIENTO', $m->COD_ASIENTO_MOVIMIENTO)
                            ->update([
                                'COD_CUENTA_CONTABLE' => $cuenta_id,
                                'TXT_CUENTA_CONTABLE' => $cuenta_objetivo,
                                'COD_USUARIO_MODIF_AUD' => $usuario_id,
                                'FEC_USUARIO_MODIF_AUD' => $fecha_actual
                            ]);
                        $actualizados++;
                    }
                }
            }

            DB::commit();

            return response()->json([
                'valid' => true,
                'mensaje' => "Se actualizó la cuenta contable a '{$cuenta_objetivo}' en {$actualizados} movimiento(s).",
                'cod_operacion' => $cod_operacion
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'valid' => false,
                'mensaje' => 'Error al sincronizar la cuenta contable: ' . $e->getMessage()
            ]);
        }
    }

    public function actionAjaxCambiarCuentaMovimientoAsiento(Request $request)
    {
        $cod_asiento_movimiento = $request['cod_asiento_movimiento'] ?? '';
        $nueva_cuenta = trim($request['nro_cuenta'] ?? '');

        if (empty($cod_asiento_movimiento) || empty($nueva_cuenta)) {
            return response()->json(['valid' => false, 'mensaje' => 'Datos incompletos para actualizar la cuenta.']);
        }

        $mov = DB::table('WEB.asientomovimientos')
            ->where('COD_ASIENTO_MOVIMIENTO', $cod_asiento_movimiento)
            ->first();

        if (!$mov) {
            return response()->json(['valid' => false, 'mensaje' => 'No se encontró el movimiento contable solicitado.']);
        }

        $ast = DB::table('WEB.asientos')
            ->where('COD_ASIENTO', $mov->COD_ASIENTO)
            ->first();

        $empresa_id = $mov->COD_EMPR ?: ($ast->COD_EMPR ?? '');
        $anio = $ast ? date('Y', strtotime($ast->FEC_ASIENTO)) : date('Y');

        $cuenta_db = DB::table('WEB.cuentacontables')
            ->where('nro_cuenta', $nueva_cuenta)
            ->where('empresa_id', $empresa_id)
            ->where('anio', $anio)
            ->where('activo', 1)
            ->first();

        if (!$cuenta_db) {
            $cuenta_db = DB::table('WEB.cuentacontables')
                ->where('nro_cuenta', $nueva_cuenta)
                ->where('empresa_id', $empresa_id)
                ->where('activo', 1)
                ->first();
        }

        $cuenta_id = $cuenta_db ? $cuenta_db->id : $nueva_cuenta;
        $usuario_id = Session::get('usuario')->id ?? 'ADMIN';
        $fecha_actual = date('Ymd H:i:s');

        try {
            DB::table('WEB.asientomovimientos')
                ->where('COD_ASIENTO_MOVIMIENTO', $cod_asiento_movimiento)
                ->update([
                    'COD_CUENTA_CONTABLE' => $cuenta_id,
                    'TXT_CUENTA_CONTABLE' => $nueva_cuenta,
                    'COD_USUARIO_MODIF_AUD' => $usuario_id,
                    'FEC_USUARIO_MODIF_AUD' => $fecha_actual
                ]);

            return response()->json([
                'valid' => true,
                'mensaje' => "Cuenta cambiada exitosamente a '{$nueva_cuenta}'.",
                'cod_operacion' => $ast->TXT_REFERENCIA ?? ''
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'valid' => false,
                'mensaje' => 'Error al cambiar la cuenta contable: ' . $e->getMessage()
            ]);
        }
    }

    public function actionAjaxRecalcularAsientoDolaresOperacion(Request $request)
    {
        $cod_operacion = $request['cod_operacion'] ?? '';

        if (empty($cod_operacion)) {
            return response()->json(['valid' => false, 'mensaje' => 'Código de operación no proporcionado.']);
        }

        $operativo = DB::table('TES.OPERACION_CAJA')
            ->where('COD_OPERACION_CAJA', $cod_operacion)
            ->first();

        if (!$operativo) {
            return response()->json(['valid' => false, 'mensaje' => 'No se encontró la operación de caja/banco seleccionada.']);
        }

        $op_debe_mn = (float)($operativo->CAN_DEBE_MN ?? 0);
        $op_haber_mn = (float)($operativo->CAN_HABER_MN ?? 0);
        $op_debe_me = (float)($operativo->CAN_DEBE_ME ?? 0);
        $op_haber_me = (float)($operativo->CAN_HABER_ME ?? 0);
        $op_tc = (float)($operativo->CAN_TIPO_CAMBIO ?? 0);

        if ($op_debe_me <= 0 && $op_haber_me <= 0) {
            return response()->json(['valid' => false, 'mensaje' => 'La operación no tiene un monto en dólares (ME) válido registrado.']);
        }

        if ($op_tc <= 0) {
            if ($op_debe_me > 0 && $op_debe_mn > 0) {
                $op_tc = $op_debe_mn / $op_debe_me;
            } else if ($op_haber_me > 0 && $op_haber_mn > 0) {
                $op_tc = $op_haber_mn / $op_haber_me;
            } else {
                $op_tc = 1.0;
            }
        }

        $asientos = DB::table('WEB.asientos')
            ->where('TXT_REFERENCIA', $cod_operacion)
            ->where('COD_ESTADO', 1)
            ->get();

        if (count($asientos) === 0) {
            return response()->json(['valid' => false, 'mensaje' => 'No se encontraron asientos contables vinculados a esta operación.']);
        }

        $usuario_id = Session::get('usuario')->id ?? 'ADMIN';
        $fecha_actual = date('Ymd H:i:s');

        try {
            DB::beginTransaction();

            $asientos_actualizados = 0;

            foreach ($asientos as $ast) {
                $movimientos = DB::table('WEB.asientomovimientos')
                    ->where('COD_ASIENTO', $ast->COD_ASIENTO)
                    ->where('COD_ESTADO', 1)
                    ->get();

                if (count($movimientos) === 0) continue;

                $mov_10 = null;
                foreach ($movimientos as $m) {
                    if (strpos(trim($m->TXT_CUENTA_CONTABLE), '10') === 0) {
                        $mov_10 = $m;
                        break;
                    }
                }

                $wrong_me = 0;
                if ($mov_10) {
                    $wrong_me = (float)$mov_10->CAN_DEBE_ME > 0 ? (float)$mov_10->CAN_DEBE_ME : (float)$mov_10->CAN_HABER_ME;
                } else {
                    $m_first = $movimientos[0];
                    $wrong_me = (float)$m_first->CAN_DEBE_ME > 0 ? (float)$m_first->CAN_DEBE_ME : (float)$m_first->CAN_HABER_ME;
                }

                $real_me = $op_debe_me > 0 ? $op_debe_me : $op_haber_me;
                $factor = ($wrong_me > 0 && $real_me > 0) ? ($real_me / $wrong_me) : 1.0;

                $new_tot_debe = 0;
                $new_tot_haber = 0;

                foreach ($movimientos as $m) {
                    $is_10 = (strpos(trim($m->TXT_CUENTA_CONTABLE), '10') === 0);

                    if ($is_10) {
                        $new_debe_me  = $op_debe_me;
                        $new_haber_me = $op_haber_me;
                        $new_debe_mn  = $op_debe_mn;
                        $new_haber_mn = $op_haber_mn;
                    } else {
                        $old_debe_me  = (float)$m->CAN_DEBE_ME;
                        $old_haber_me = (float)$m->CAN_HABER_ME;

                        $new_debe_me  = round($old_debe_me * $factor, 4);
                        $new_haber_me = round($old_haber_me * $factor, 4);

                        $new_debe_mn  = round($new_debe_me * $op_tc, 4);
                        $new_haber_mn = round($new_haber_me * $op_tc, 4);
                    }

                    DB::table('WEB.asientomovimientos')
                        ->where('COD_ASIENTO_MOVIMIENTO', $m->COD_ASIENTO_MOVIMIENTO)
                        ->update([
                            'CAN_DEBE_ME'  => $new_debe_me,
                            'CAN_HABER_ME' => $new_haber_me,
                            'CAN_DEBE_MN'  => $new_debe_mn,
                            'CAN_HABER_MN' => $new_haber_mn,
                            'COD_USUARIO_MODIF_AUD' => $usuario_id,
                            'FEC_USUARIO_MODIF_AUD' => $fecha_actual
                        ]);

                    $new_tot_debe  += $new_debe_mn;
                    $new_tot_haber += $new_haber_mn;
                }

                DB::table('WEB.asientos')
                    ->where('COD_ASIENTO', $ast->COD_ASIENTO)
                    ->update([
                        'CAN_TOTAL_DEBE'  => $new_tot_debe,
                        'CAN_TOTAL_HABER' => $new_tot_haber,
                        'COD_USUARIO_MODIF_AUD' => $usuario_id,
                        'FEC_USUARIO_MODIF_AUD' => $fecha_actual
                    ]);

                $asientos_actualizados++;
            }

            DB::commit();

            return response()->json([
                'valid' => true,
                'mensaje' => "Se recalculó exitosamente el asiento contable con el monto dólares real de la operación.",
                'cod_operacion' => $cod_operacion
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'valid' => false,
                'mensaje' => 'Error al recalcular el asiento en dólares: ' . $e->getMessage()
            ]);
        }
    }



    public function actionAjaxObtenerTipoCambioFecha(Request $request)
    {
        $fecha = $request['fecha'] ?? date('Y-m-d');
        $tc = DB::table('CMP.TIPO_CAMBIO')
            ->where('FEC_CAMBIO', $fecha)
            ->value('CAN_COMPRA');

        if (!$tc) {
            $tc = DB::table('CMP.TIPO_CAMBIO')
                ->where('FEC_CAMBIO', $fecha)
                ->value('CAN_VENTA');
        }

        if (!$tc) {
            $tc = 3.750;
        }

        return response()->json([
            'valid' => true,
            'tc' => (float)$tc
        ]);
    }

    public function actionAjaxCargarAsientoConciliacion(Request $request)
    {
        $cod_asiento = $request['cod_asiento'] ?? '';
        $empresa_id = Session::get('empresas_meta')->COD_EMPR;

        $asiento = DB::table('WEB.asientos')
            ->where('COD_ASIENTO', $cod_asiento)
            ->first();

        if (!$asiento) {
            return response()->json(['ok' => false, 'mensaje' => 'Asiento contable no encontrado.']);
        }

        $movimientos = DB::table('WEB.asientomovimientos')
            ->where('COD_ASIENTO', $cod_asiento)
            ->where('COD_ESTADO', 1)
            ->orderBy('NRO_LINEA', 'asc')
            ->get();

        $anio = date('Y', strtotime($asiento->FEC_ASIENTO));

        $cuentas = DB::table('WEB.cuentacontables')
            ->where('empresa_id', $empresa_id)
            ->where('anio', $anio)
            ->where('activo', 1)
            ->select('id', 'nro_cuenta', 'nombre')
            ->orderBy('nro_cuenta', 'asc')
            ->get();

        if (count($cuentas) == 0) {
            $cuentas = DB::table('WEB.cuentacontables')
                ->where('empresa_id', $empresa_id)
                ->where('activo', 1)
                ->select('id', 'nro_cuenta', 'nombre')
                ->orderBy('nro_cuenta', 'asc')
                ->get();
        }

        return response()->json([
            'ok' => true,
            'asiento' => $asiento,
            'asientomovimiento' => $movimientos,
            'cuentas' => $cuentas
        ]);
    }

    public function actionAjaxGuardarAsientoConciliacion(Request $request)
    {
        return $this->actionAjaxGuardarAsientoContable($request);
    }

    public function actionGestionReportesContabilidadOperativo($idopcion)
    {

        View::share('titulo', 'Reportes Validaciones Contabilidad Operativo');

        $sel_reporte = 0;
        $sel_periodo = '';
        $anio = $this->anio;
        $array_anio_pc = $this->pc_array_anio_cuentas_contable(Session::get('empresas_meta')->COD_EMPR);
        $combo_anio_pc = $this->gn_generacion_combo_array('Seleccione año', '', $array_anio_pc);
        $combo_reporte = array(0 => 'VALIDACION DE COMPRAS', 1 => 'VALIDACION DE RxH', 2 => 'VALIDACIÓN REV. IGV', 3 => 'VALIDACIÓN DE VENTAS', 4 => 'VALIDACIÓN BC VS ASIENTOS', 5 => 'VALIDACIONES CONSOLIDADAS - EGyP');;
        $combo_periodo = $this->gn_combo_periodo_xanio_xempresa($anio, Session::get('empresas_meta')->COD_EMPR, '', 'Seleccione periodo');
        $funcion = $this;

        return View::make('reporte/reportescontabilidadoperativo',
            [
                'combo_reporte' => $combo_reporte,
                'combo_anio_pc' => $combo_anio_pc,
                'combo_periodo' => $combo_periodo,
                'anio' => $anio,
                'sel_reporte' => $sel_reporte,
                'sel_periodo' => $sel_periodo,
                'idopcion' => $idopcion,
                'funcion' => $funcion,
            ]);
    }

    public function actionGestionLibrosMayorDiario($idopcion)
    {

        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Ver');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/
        View::share('titulo', 'Generacion del libro mayor y diario');
        $sel_libro = '';
        $sel_periodo = '';


        $anio = $this->anio;
        $array_anio_pc = $this->pc_array_anio_cuentas_contable(Session::get('empresas_meta')->COD_EMPR);
        $combo_anio_pc = $this->gn_generacion_combo_array('Seleccione año', '', $array_anio_pc);
        $combo_libro = $this->gn_generacion_combo_libro('Seleccione tipo asiento');
        $combo_periodo = $this->gn_combo_periodo_xanio_xempresa($anio, Session::get('empresas_meta')->COD_EMPR, '', 'Seleccione periodo');
        $funcion = $this;
        $combo_tran_gratuita = $this->gn_combo_transferencia_gratuita();
        $lista_asiento = array();

//        $writer = WriterEntityFactory::createXLSXWriter();
//// $writer = WriterEntityFactory::createODSWriter();
//// $writer = WriterEntityFactory::createCSVWriter();
//
//        $writer->openToFile('D:\Descargas\excel_prueba_08.xlsx'); // write data to a file or to a PHP stream
////$writer->openToBrowser($fileName); // stream data directly to the browser
//
//        $style = (new StyleBuilder())
//            ->setFontBold()
//            ->setFontSize(15)
//            ->setFontColor(Color::BLACK)
//            ->setShouldWrapText()
//            ->setCellAlignment(CellAlignment::CENTER)
//            ->build();
//
//        $border = (new BorderBuilder())
//            ->setBorderRight(Color::BLACK, Border::WIDTH_MEDIUM, Border::STYLE_SOLID)
//            ->setBorderLeft(Color::BLACK, Border::WIDTH_MEDIUM, Border::STYLE_SOLID)
//            ->setBorderTop(Color::BLACK, Border::WIDTH_MEDIUM, Border::STYLE_SOLID)
//            ->setBorderBottom(Color::BLACK, Border::WIDTH_MEDIUM, Border::STYLE_SOLID)
//            ->build();
//
//        $style_b = (new StyleBuilder())
//            ->setBorder($border)
//            ->build();
//
//        $cells = [
//            WriterEntityFactory::createCell('Carl'),
//            WriterEntityFactory::createCell('is'),
//            WriterEntityFactory::createCell('great!'),
//        ];
//
//        /** add a row at a time */
//        $singleRow = WriterEntityFactory::createRow($cells, $style);
//        $writer->addRow($singleRow);
//
//        /** add multiple rows at a time */
//        $multipleRows = [
//            WriterEntityFactory::createRow($cells),
//            WriterEntityFactory::createRow($cells),
//        ];
//        $writer->addRows($multipleRows);
//
//        /** Shortcut: add a row from an array of values */
//        $values = ['Carl', 'is', 'great!'];
//        $rowFromValues = WriterEntityFactory::createRowFromArray($values);
//        $rowFromValues->setStyle($style_b);
//        $writer->addRow($rowFromValues);
//
//        $writer->close();

        /*
        $options = array(
            'username' => 'Administrador',
            'password' => 'T3@m5y5jdf1ndu@m3r1c@'
        );

        $ssrs = new Report('http://10.1.0.201/ReportServer/', $options);
        $result = $ssrs->loadReport('/Reportes/OSIRIS/AD_KARDEX');

        $reportParameters = array(
            'COD_EMPR' => 'IACHEM0000010394',
            'COD_CENTRO' => 'CEN0000000000001',
            'USUARIO' => 'AIDROGOC',
            'EMPRESA' => 'INTERNACIONAL',
            'fec_inicio' => '2024-11-01',
            'fec_fin' => '2024-11-30',
            'PRODUCTO' => 'SERVICIO',
            'COD_PRODUCTO' => 'PRD0000000003463',
            'COD_ALMACEN' => 'IICHAL0000000157'
        );

        $parameters = new ExecutionParameters($reportParameters);

        $ssrs->setSessionId($result->executionInfo->ExecutionID)->setExecutionParameters($parameters);;

        //$ssrs = new \SSRS\Report('http://10.1.0.201/ReportServer/', array('username' => 'Administrador', 'password' => 'T3@m5y5jdf1ndu@m3r1c@'));
        //dd($ssrs->listChildren('/Reportes'));

        return $ssrs->render('PDF'); // PDF | XML | CSV
*/
        return View::make('reporte/librodiarioymayor',
            [
                'combo_libro' => $combo_libro,
                'combo_anio_pc' => $combo_anio_pc,
                'combo_periodo' => $combo_periodo,
                'combo_tran_gratuita' => $combo_tran_gratuita,
                'anio' => $anio,
                'sel_libro' => $sel_libro,
                'sel_periodo' => $sel_periodo,
                'idopcion' => $idopcion,
                'funcion' => $funcion,
                'lista_asiento' => $lista_asiento,
                'combo_stack' => [],
                'stack' => ''
            ]);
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
            ->setFormat('0.00')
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

        foreach ($listaasiento as $item) {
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
                WriterEntityFactory::createCell($item['fecha_emision_13'], $style_fecha),
                WriterEntityFactory::createCell($item['fecha_vencimiento_14'], $style_fecha),
                WriterEntityFactory::createCell($item['fecha_emision_15'], $style_fecha),
                WriterEntityFactory::createCell($item['glosa_16'], $style_general),
                WriterEntityFactory::createCell($item['referencia_glosa_17'], $style_general),
                WriterEntityFactory::createCell(number_format($item['debe_18'], 2, '.', ''), $style_number),
                WriterEntityFactory::createCell(number_format($item['haber_19'], 2, '.', ''), $style_number),
                WriterEntityFactory::createCell($item['datoestructurado_20'], $style_general),
                WriterEntityFactory::createCell($item['campo_21'], $style_general)
            ];
            $singleRow = WriterEntityFactory::createRow($cells);
            $writer->addRow($singleRow);
        }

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

    public function actionDescargarArchivoDiarioMayor(Request $request)
    {

        set_time_limit(0);
        ini_set("memory_limit", -1);
        ini_set('max_execution_time', 0);

        $anio = $request['anio'];
        $periodo_id = $request['periodo_id'];
        $libro_id = $request['libro_id'];
        $data_archivo = $request['data_archivo'];

        $periodo = CONPeriodo::where('COD_PERIODO', '=', $periodo_id)->first();
        $mes = str_pad($periodo->COD_MES, 2, "0", STR_PAD_LEFT);

        //LIBRO DIARIO
        if ($libro_id == 'LD') {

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
                $nombre = $this->rp_crear_nombre_diario($anio, $mes) . '.txt';
                $path = storage_path('diario/ple/' . $nombre);

                $empresa = Session::get('empresas_meta')->COD_EMPR;

                $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.LISTAR_FORMATO_ASIENTOS_DIARIO_MAYOR @COD_PERIODO = ?,
                                                                        @COD_EMPRESA = ?, @IND_LIBRO = ?');

                $stmt->bindParam(1, $periodo_id, PDO::PARAM_STR);
                $stmt->bindParam(2, $empresa, PDO::PARAM_STR);
                $stmt->bindParam(3, $libro_id, PDO::PARAM_STR);
                $stmt->execute();

                $listaasiento = $stmt->fetchAll(PDO::FETCH_ASSOC);

                $this->rp_archivo_ple_diario_nuevo($anio, $mes, $listaasiento, $nombre, $path);

                if (file_exists($path)) {
                    return Response::download($path);
                }

            } else {
                if ($data_archivo == 'excel') {

                    //$titulo = 'REGISTRO-DIARIO-' . Session::get('empresas_meta')->NOM_EMPR;

                    $nombre = $this->rp_crear_nombre_diario($anio, $mes) . '.xlsx';
                    $path = storage_path('diario/folder/' . $nombre);

                    $empresa = Session::get('empresas_meta')->COD_EMPR;

                    $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.LISTAR_FORMATO_ASIENTOS_DIARIO_MAYOR @COD_PERIODO = ?,
                                                                        @COD_EMPRESA = ?, @IND_LIBRO = ?');

                    $stmt->bindParam(1, $periodo_id, PDO::PARAM_STR);
                    $stmt->bindParam(2, $empresa, PDO::PARAM_STR);
                    $stmt->bindParam(3, $libro_id, PDO::PARAM_STR);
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
        if ($libro_id == 'LM') {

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
                $nombre = $this->rp_crear_nombre_mayor($anio, $mes) . '.txt';
                $path = storage_path('mayor/ple/' . $nombre);

                $empresa = Session::get('empresas_meta')->COD_EMPR;

                $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.LISTAR_FORMATO_ASIENTOS_DIARIO_MAYOR @COD_PERIODO = ?,
                                                                        @COD_EMPRESA = ?, @IND_LIBRO = ?');

                $stmt->bindParam(1, $periodo_id, PDO::PARAM_STR);
                $stmt->bindParam(2, $empresa, PDO::PARAM_STR);
                $stmt->bindParam(3, $libro_id, PDO::PARAM_STR);
                $stmt->execute();

                $listaasiento = $stmt->fetchAll(PDO::FETCH_ASSOC);

                $this->rp_archivo_ple_mayor_nuevo($anio, $mes, $listaasiento, $nombre, $path);

                if (file_exists($path)) {
                    return Response::download($path);
                }

            } else {
                if ($data_archivo == 'excel') {

                    $nombre = $this->rp_crear_nombre_mayor($anio, $mes) . '.xlsx';
                    $path = storage_path('mayor/folder/' . $nombre);

                    $empresa = Session::get('empresas_meta')->COD_EMPR;

                    $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.LISTAR_FORMATO_ASIENTOS_DIARIO_MAYOR @COD_PERIODO = ?,
                                                                        @COD_EMPRESA = ?, @IND_LIBRO = ?');

                    $stmt->bindParam(1, $periodo_id, PDO::PARAM_STR);
                    $stmt->bindParam(2, $empresa, PDO::PARAM_STR);
                    $stmt->bindParam(3, $libro_id, PDO::PARAM_STR);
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
        if ($libro_id == 'PC') {

            if ($data_archivo == 'ple') {

                //$listaasiento 	= 	$this->pc_lista_cuentas_contable(Session::get('empresas_meta')->COD_EMPR,$anio);

                $nombre = $this->rp_crear_nombre_plan_contable($anio, $mes) . '.txt';
                $path = storage_path('plancontable/ple/' . $nombre);

                $empresa = Session::get('empresas_meta')->COD_EMPR;

                $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.LISTAR_FORMATO_ASIENTOS_DIARIO_MAYOR @COD_PERIODO = ?,
                                                                        @COD_EMPRESA = ?, @IND_LIBRO = ?');

                $stmt->bindParam(1, $periodo_id, PDO::PARAM_STR);
                $stmt->bindParam(2, $empresa, PDO::PARAM_STR);
                $stmt->bindParam(3, $libro_id, PDO::PARAM_STR);
                $stmt->execute();

                $listaasiento = $stmt->fetchAll(PDO::FETCH_ASSOC);

                $this->rp_archivo_ple_plan_contable_nuevo($anio, $mes, $listaasiento, $nombre, $path, $periodo);

                if (file_exists($path)) {
                    return Response::download($path);
                }

            } else {
                if ($data_archivo == 'excel') {

                    $nombre = $this->rp_crear_nombre_plan_contable($anio, $mes) . '.xlsx';
                    $path = storage_path('plancontable/folder/' . $nombre);

                    $empresa = Session::get('empresas_meta')->COD_EMPR;

                    $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.LISTAR_FORMATO_ASIENTOS_DIARIO_MAYOR @COD_PERIODO = ?,
                                                                        @COD_EMPRESA = ?, @IND_LIBRO = ?');

                    $stmt->bindParam(1, $periodo_id, PDO::PARAM_STR);
                    $stmt->bindParam(2, $empresa, PDO::PARAM_STR);
                    $stmt->bindParam(3, $libro_id, PDO::PARAM_STR);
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

    public function actionDescargarReportesContabilidadOperativo(Request $request)
    {

        set_time_limit(0);
        ini_set("memory_limit", -1);
        ini_set('max_execution_time', 0);

        $titulo = '';
        $reporte_id = $request['reporte_id'];
        $periodo_inicio_id = $request['periodo_inicio_id'];
        $periodo_fin_id = $request['periodo_fin_id'];

        $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON; SET ARITHABORT ON; EXEC [WEB].[REPORTES_CONTABILIDAD_ASIENTOS_OPERATIVO] @COD_PERIODO = ?,
                                                                                                                                  @COD_PERIODO_FIN = ?,
                                                                                                                                  @IND_REPORTE = ?');
        $stmt->bindParam(1, $periodo_inicio_id, PDO::PARAM_STR);
        $stmt->bindParam(2, $periodo_fin_id, PDO::PARAM_STR);
        $stmt->bindParam(3, $reporte_id, PDO::PARAM_STR);
        $stmt->execute();

        $listaasiento = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if ($reporte_id == '0') {
            $listaasiento = $this->agregarUsuarioAprobacionAsientos($listaasiento);
        }

        $empresa = Session::get('empresas_meta')->NOM_EMPR;

        $nombre = 'ValidacionesAsientosContabilidad(' . $empresa . ')';

        $periodo = CONPeriodo::where('COD_PERIODO', '=', $periodo_inicio_id)->first();
        $periodo_01 = CONPeriodo::where('COD_PERIODO', '=', $periodo_fin_id)->first();

        /*
        $format = array(
            'B' => NumberFormat::FORMAT_DATE_YYYYMMDD,
            'I:N' => '#,##0.00',
            'Q:S' => '#,##0.00',
            'V:X' => '#,##0.00',
            'AA:AB' => '#,##0.00',
            'AE:AH' => '#,##0.00'
        );*/

        $format = array(
            'E' => \PhpOffice\PhpSpreadsheet\Style\NumberFormat::FORMAT_DATE_YYYYMMDD,

            // Totales
            'K:Q' => '#,##0.00',

            // CTA 18
            'T:U' => '#,##0.00',

            // CTA 33
            'X:Y' => '#,##0.00',

            // CTA 60
            'AB:AC' => '#,##0.00',

            // CTA 61-69
            'AF:AG' => '#,##0.00',

            // CTA 2
            'AJ:AK' => '#,##0.00',

            // CTA 4
            'AN:AO' => '#,##0.00',

            // CTA 40
            'AR:AS' => '#,##0.00',

            // CTA 42-43
            'AV:AW' => '#,##0.00',

            // CTA 9
            'AZ:BA' => '#,##0.00',

            // CTA 7
            'BD:BE' => '#,##0.00',
        );

        switch ($reporte_id) {
            case '0':
                $titulo = $empresa . ' - VALIDACIONES DE COMPRAS VERSUS ASIENTOS CONTABLES Y DESTINOS DEL PERIODO ' . str_pad($periodo->COD_MES, 2, '0', STR_PAD_LEFT) . $periodo->COD_ANIO . ' - ' . str_pad($periodo_01->COD_MES, 2, '0', STR_PAD_LEFT) . $periodo_01->COD_ANIO;
                break;
            case '1':
                $titulo = $empresa . ' - VALIDACIONES DE RECIBOS POR HONORARIOS VERSUS ASIENTOS CONTABLES Y DESTINOS DEL PERIODO ' . str_pad($periodo->COD_MES, 2, '0', STR_PAD_LEFT) . $periodo->COD_ANIO . ' - ' . str_pad($periodo_01->COD_MES, 2, '0', STR_PAD_LEFT) . $periodo_01->COD_ANIO;
                $format = array(
                    'B' => NumberFormat::FORMAT_DATE_YYYYMMDD,
                    'I' => '#,##0.00',
                    'L:N' => '#,##0.00',
                    'Q:S' => '#,##0.00',
                    'V:W' => '#,##0.00',
                    'Z:AC' => '#,##0.00',
                );
                break;
            case '2':
                $titulo = $empresa . ' - VALIDACIONES DE REVERSIONES DEL IGV VERSUS ASIENTOS CONTABLES DEL PERIODO ' . str_pad($periodo->COD_MES, 2, '0', STR_PAD_LEFT) . $periodo->COD_ANIO . ' - ' . str_pad($periodo_01->COD_MES, 2, '0', STR_PAD_LEFT) . $periodo_01->COD_ANIO;
                $format = array(
                    'B' => NumberFormat::FORMAT_DATE_YYYYMMDD,
                    'H:J' => '#,##0.00',
                    'M:N' => '#,##0.00',
                    'Q:S' => '#,##0.00'
                );
                break;
            case '3':
                $titulo = $empresa . ' - VALIDACIONES DE VENTAS VERSUS ASIENTOS CONTABLES DEL PERIODO ' . str_pad($periodo->COD_MES, 2, '0', STR_PAD_LEFT) . $periodo->COD_ANIO . ' - ' . str_pad($periodo_01->COD_MES, 2, '0', STR_PAD_LEFT) . $periodo_01->COD_ANIO;
                $format = array(
                    'B' => NumberFormat::FORMAT_DATE_YYYYMMDD,
                    'I:N' => '#,##0.00',
                    'Q:S' => '#,##0.00'
                );
                break;
            case '4':
                $titulo = $empresa . ' - VALIDACIONES DE OPERACIONES DEL EGyP VERSUS BALANCE DE COMPROBACIÓN DEL PERIODO ' . str_pad($periodo->COD_MES, 2, '0', STR_PAD_LEFT) . $periodo->COD_ANIO . ' - ' . str_pad($periodo_01->COD_MES, 2, '0', STR_PAD_LEFT) . $periodo_01->COD_ANIO;
                $format = array(
                    'C:D' => '#,##0.00',
                    'G:H' => '#,##0.00'
                );
                break;
            case '5':
                $titulo = $empresa . ' - VALIDACIONES CONSOLIDADAS CON EL ESTADOS DE GANANCIAS Y PERDIDAS ' . str_pad($periodo->COD_MES, 2, '0', STR_PAD_LEFT) . $periodo->COD_ANIO . ' - ' . str_pad($periodo_01->COD_MES, 2, '0', STR_PAD_LEFT) . $periodo_01->COD_ANIO;
                $format = array(
                    'C:E' => '#,##0.00'
                );
                break;
        }

        // Mapeo de las vistas según el reporte_id
        $vistas = [
            '0' => 'reporte/excel/alistareportescontabilidadoperativonuevo',
            '1' => 'reporte/excel/alistareportescontabilidadoperativorh',
            '2' => 'reporte/excel/alistareportescontabilidadoperativorev',
            '3' => 'reporte/excel/alistareportescontabilidadoperativoventa',
            '4' => 'reporte/excel/alistareportescontabilidadoperativobalance',
            '5' => 'reporte/excel/alistareportescontabilidadoperativoconsolidado',
        ];

        // Verificar si el ID existe en el arreglo
        if (array_key_exists($reporte_id, $vistas)) {
            if ($reporte_id == '0') {
                // ─── OPTIMIZACIÓN: fromArray para VALIDACIÓN DE COMPRAS ───
                // Usa inserción directa en vez de parsear HTML, reduciendo el tiempo de
                // generación de >90 segundos a ~10 segundos sin perder ninguna columna.

                // Calcular asientos y documentos duplicados para resaltado pastel
                $invalidSeries_dl = [
                    'BAJA ANT', 'RECLASIF', 'EXTORNO', 'AJUSTE', 'G', 'P', 'REGULARI',
                    'REV IGV', 'REV FT F', 'ACTIVAC', 'ITF BBVA', 'ITF BCP', 'CARTA 06',
                    'CARTA 11', 'CARTA 12', '10.2025', '10.2026'
                ];
                $asiento_counts_dl = [];
                $doc_counts_dl = [];
                foreach ($listaasiento as $item) {
                    $ast = trim($item['COD_ASIENTO'] ?? '');
                    if ($ast !== '') {
                        $asiento_counts_dl[$ast] = ($asiento_counts_dl[$ast] ?? 0) + 1;
                    }
                    $serie = trim($item['SERIE'] ?? '');
                    $corr = trim($item['CORRELATIVO'] ?? '');
                    $ruc = trim($item['RUC_PROVEEDOR'] ?? '');
                    if (!empty($serie) && !empty($corr) && $corr !== '00000000' && !empty($ruc) && !in_array(strtoupper($serie), $invalidSeries_dl)) {
                        $docKey = $serie . '-' . $corr . '-' . $ruc;
                        $doc_counts_dl[$docKey] = ($doc_counts_dl[$docKey] ?? 0) + 1;
                    }
                }

                $pastel_colors_dl = [
                    'FFD1D1', 'FFE0B2', 'FFF9C4', 'C8E6C9', 'B2EBF2', 'BBDEFB',
                    'C5CAE9', 'D1C4E9', 'F8BBD0', 'E0F2F1', 'E8EAF6', 'FFECB3',
                    'F0F4C3', 'DCEDC8', 'E0F7FA', 'FFEBEE'
                ];
                $group_colors_dl = [];
                $color_idx_dl = 0;
                foreach ($listaasiento as $item) {
                    $ast = trim($item['COD_ASIENTO'] ?? '');
                    $serie = trim($item['SERIE'] ?? '');
                    $corr = trim($item['CORRELATIVO'] ?? '');
                    $ruc = trim($item['RUC_PROVEEDOR'] ?? '');
                    $docKey = (!empty($serie) && !empty($corr) && $corr !== '00000000' && !empty($ruc) && !in_array(strtoupper($serie), $invalidSeries_dl)) ? ($serie . '-' . $corr . '-' . $ruc) : '';

                    $g = '';
                    if (!empty($docKey) && ($doc_counts_dl[$docKey] ?? 0) > 1) {
                        $g = 'DOC:' . $docKey;
                    } elseif (!empty($ast) && ($asiento_counts_dl[$ast] ?? 0) > 1) {
                        $g = 'AST:' . $ast;
                    }

                    if ($g !== '' && !isset($group_colors_dl[$g])) {
                        $group_colors_dl[$g] = $pastel_colors_dl[$color_idx_dl % count($pastel_colors_dl)];
                        $color_idx_dl++;
                    }
                }

                // Encabezados (idénticos al blade original)
                $headers_dl = [
                    'Periodo', 'Nro CUO', 'Nro Asiento', 'Operación', 'Fecha De Emisión',
                    'Tipo Doc. Tabla 10 Sunat', 'Serie', 'Correlativo', 'Ruc Proveedor', 'Proveedor',
                    'Base Imponible (18%)', 'Retención Imp. Rta 4ta', 'Base Imponible (10%)',
                    'Base Inafecta', 'Base Exonerada', 'Igv', 'Total',
                    'Cuenta Contable- 18', 'Descripcion', 'Debe', 'Haber',
                    'Cuenta Contable- 33', 'Descripcion', 'Debe', 'Haber',
                    'Cuenta Contable- Elem 60', 'Descripcion', 'Debe', 'Haber',
                    'Cuenta Contable- 62 -67', 'Descripcion', 'Debe', 'Haber',
                    'Cuenta Contable- Elem 2', 'Descripcion', 'Debe', 'Haber',
                    'Cuenta Contable- elem 4', 'Descripcion', 'Debe', 'Haber',
                    'Cuenta Contable- Elem. 40', 'Descripcion', 'Debe', 'Haber',
                    'Cuenta Contable', 'Descripcion', 'Debe', 'Haber',
                    'Cuenta Contable', 'Descripcion', 'Debe', 'Haber',
                    'Cuenta Contable', 'Descripcion', 'Debe', 'Haber',
                    'Usuario Aprobación',
                ];

                // Construir filas y mapa de colores
                $rows_dl = [$headers_dl];
                $rowColorMap_dl = []; // rowIndex => color hex
                $rowIdx_dl = 2; // fila 1 es encabezado

                foreach ($listaasiento as $item) {
                    $ast = trim($item['COD_ASIENTO'] ?? '');
                    $serie = trim($item['SERIE'] ?? '');
                    $corr = trim($item['CORRELATIVO'] ?? '');
                    $ruc = trim($item['RUC_PROVEEDOR'] ?? '');
                    $docKey = (!empty($serie) && !empty($corr) && $corr !== '00000000' && !empty($ruc) && !in_array(strtoupper($serie), $invalidSeries_dl)) ? ($serie . '-' . $corr . '-' . $ruc) : '';

                    $g = '';
                    if (!empty($docKey) && ($doc_counts_dl[$docKey] ?? 0) > 1) {
                        $g = 'DOC:' . $docKey;
                    } elseif (!empty($ast) && ($asiento_counts_dl[$ast] ?? 0) > 1) {
                        $g = 'AST:' . $ast;
                    }

                    $isRep = ($g !== '' && isset($group_colors_dl[$g]));
                    if ($isRep) {
                        $rowColorMap_dl[$rowIdx_dl] = $group_colors_dl[$g];
                    }
                    $cuoStr = $item['COD_ASIENTO'] . ($isRep ? ' (Repetido)' : '');
                    $fechaEmision = !empty($item['FECHA_EMISION']) ? date('Y-m-d', strtotime($item['FECHA_EMISION'])) : '';

                    $rows_dl[] = [
                        $item['PERIODO'], $cuoStr, $item['CUO'], $item['OPERACION'], $fechaEmision,
                        $item['TABLA_10'], $item['SERIE'], $item['CORRELATIVO'],
                        $item['RUC_PROVEEDOR'], $item['PROVEEDOR'],
                        $item['B18'] != 0 ? $item['B18'] : '', '',
                        $item['B10'] != 0 ? $item['B10'] : '',
                        $item['BINA'] != 0 ? $item['BINA'] : '',
                        $item['BEXO'] != 0 ? $item['BEXO'] : '',
                        $item['IGV'] != 0 ? $item['IGV'] : '',
                        $item['TOTAL'] != 0 ? $item['TOTAL'] : '',
                        $item['CTA_18'] ?? '', $item['NOM_CTA_18'] ?? '',
                        $item['DEBE_18'] ?? 0, $item['HABER_18'] ?? 0,
                        $item['CTA_33'] ?? '', $item['NOM_CTA_33'] ?? '',
                        $item['DEBE_33'] ?? 0, $item['HABER_33'] ?? 0,
                        $item['CTA_60'] ?? '', $item['NOM_CTA_60'] ?? '',
                        $item['DEBE_60'] ?? 0, $item['HABER_60'] ?? 0,
                        $item['CTA_61_69'] ?? '', $item['NOM_CTA_61_69'] ?? '',
                        $item['DEBE_61_69'] ?? 0, $item['HABER_61_69'] ?? 0,
                        $item['CTA_2'] ?? '', $item['NOM_CTA_2'] ?? '',
                        $item['DEBE_2'] ?? 0, $item['HABER_2'] ?? 0,
                        $item['CTA_4'] ?? '', $item['NOM_CTA_4'] ?? '',
                        $item['DEBE_4'] ?? 0, $item['HABER_4'] ?? 0,
                        $item['CTA_40'] ?? '', $item['NOM_CTA_40'] ?? '',
                        $item['DEBE_40'] ?? 0, $item['HABER_40'] ?? 0,
                        $item['CTA_42_43'] ?? '', $item['NOM_CTA_42_43'] ?? '',
                        $item['DEBE_42_43'] ?? 0, $item['HABER_42_43'] ?? 0,
                        $item['CTA_9'] ?? '', $item['NOM_CTA_9'] ?? '',
                        $item['DEBE_9'] ?? 0, $item['HABER_9'] ?? 0,
                        $item['CTA_7'] ?? '', $item['NOM_CTA_7'] ?? '',
                        $item['DEBE_7'] ?? 0, $item['HABER_7'] ?? 0,
                        $item['USUARIO_APROBACION'] ?? '',
                    ];
                    $rowIdx_dl++;
                }

                // ── Activar caché de celdas en disco para reducir pico de memoria ──
                \PHPExcel_Settings::setCacheStorageMethod(
                    \PHPExcel_CachedObjectStorageFactory::cache_to_phpTemp,
                    ['memoryCacheSize' => '128MB']
                );

                // ── Agrupar filas de color por rangos consecutivos para reducir llamadas de estilo ──
                // En vez de N applyFromArray (uno por fila), generamos rangos "A5:BF7", "A12:BF14", etc.
                $colorGroups_dl = []; // hex => [[startRow, endRow], ...]
                $prevRow_dl = null;
                $prevColor_dl = null;
                foreach ($rowColorMap_dl as $r => $color) {
                    if ($color === $prevColor_dl && $r === $prevRow_dl + 1) {
                        // Extender el rango actual
                        $colorGroups_dl[$color][count($colorGroups_dl[$color]) - 1][1] = $r;
                    } else {
                        $colorGroups_dl[$color][] = [$r, $r];
                    }
                    $prevRow_dl  = $r;
                    $prevColor_dl = $color;
                }

                Excel::create($nombre, function ($excel) use ($rows_dl, $colorGroups_dl, $periodo, $periodo_01, $format) {
                    $excel->sheet($periodo->COD_MES . $periodo->COD_ANIO . ' AL ' . $periodo_01->COD_MES . $periodo_01->COD_ANIO,
                        function ($sheet) use ($rows_dl, $colorGroups_dl, $format) {
                            $sheet->setStyle(['font' => ['name' => 'Calibri', 'size' => 9]]);

                            // Inserción directa sin parseo HTML
                            $sheet->fromArray($rows_dl, null, 'A1', false, false);

                            // Estilo encabezado
                            $sheet->getStyle('A1:BF1')->applyFromArray([
                                'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                                'fill'      => ['type' => \PHPExcel_Style_Fill::FILL_SOLID, 'color' => ['rgb' => '1D3A6D']],
                                'alignment' => ['horizontal' => \PHPExcel_Style_Alignment::HORIZONTAL_CENTER],
                                'borders'   => [
                                    'allborders' => [
                                        'style' => \PHPExcel_Style_Border::BORDER_THIN,
                                        'color' => ['rgb' => '000000'],
                                    ],
                                ],
                            ]);

                            // Colorear grupos de filas con asientos repetidos (CUO duplicado)
                            // Un applyFromArray por rango en vez de uno por fila
                            foreach ($colorGroups_dl as $color => $ranges) {
                                $fillStyle = [
                                    'fill' => [
                                        'type'  => \PHPExcel_Style_Fill::FILL_SOLID,
                                        'color' => ['rgb' => $color],
                                    ],
                                ];
                                foreach ($ranges as $range) {
                                    $sheet->getStyle('A' . $range[0] . ':BF' . $range[1])
                                        ->applyFromArray($fillStyle);
                                }
                            }

                            // Formatos numéricos
                            $sheet->setColumnFormat($format);
                        });
                })->export('xlsx');
            } else {
                Excel::create($nombre, function ($excel) use ($listaasiento, $periodo, $titulo, $vistas, $reporte_id, $format, $periodo_01) {
                    $excel->sheet($periodo->COD_MES . $periodo->COD_ANIO . ' AL ' . $periodo_01->COD_MES . $periodo_01->COD_ANIO, function ($sheet) use ($listaasiento, $periodo, $titulo, $vistas, $reporte_id, $format) {
                        $sheet->setStyle(array(
                            'font' => array(
                                'name' => 'Calibri',
                                'size' => 9
                            )
                        ));
                        $totalRows = max(count($listaasiento) + 50, 100);
                        $sheet->getStyle('A1:BF' . $totalRows)
                            ->getNumberFormat()
                            ->setFormatCode(NumberFormat::FORMAT_TEXT);
                        $sheet->setColumnFormat($format);
                        $sheet->loadView($vistas[$reporte_id])->with('lista_asiento', $listaasiento)->with('titulo', $titulo);
                    });
                })->export('xlsx');
            }
        }

        // Caso por defecto si el ID no existe
        return response()->json(['error' => 'ID de reporte no válido'], 400);

    }

    public function actionAjaxBuscarListaPleDiario(Request $request)
    {

        set_time_limit(0);
        ini_set("memory_limit", -1);
        ini_set('max_execution_time', 0);

        $anio = $request['anio'];
        $libro_id = $request['libro_id'];
        $periodo_id = $request['periodo_id'];
        $idopcion = $request['idopcion'];
        $paginacion_envio = $request['paginacion'];

        $inicio = 0;
        $fin = 0;

        if ($paginacion_envio === null or $paginacion_envio === '') {
            $paginacion_envio = 0;
            $fin = 9999;
        } else if ($paginacion_envio === 0) {
            $fin = 9999;
        } else {
            $inicio = 10000 * $paginacion_envio;
            $fin = $inicio + 9999;
        }

        $periodo = CONPeriodo::where('COD_PERIODO', '=', $periodo_id)->first();
        $mes = str_pad($periodo->COD_MES, 2, "0", STR_PAD_LEFT);

        //DIARIO
        if ($libro_id == 'LD') {

            /*
            $listaasiento 		= 	WEBAsiento::join('WEB.asientomovimientos', 'WEB.asientomovimientos.COD_ASIENTO', '=', 'WEB.asientos.COD_ASIENTO')
                                            ->where('WEB.asientos.COD_PERIODO','=',$periodo_id)
                                            ->where('WEB.asientos.COD_EMPR','=',Session::get('empresas_meta')->COD_EMPR)
                                            //->where('WEB.asientos.COD_ASIENTO','=','ICCHAC0000002607')
                                            ->where('WEB.asientos.COD_CATEGORIA_ESTADO_ASIENTO','=','IACHTE0000000025')
                                            ->orderby('WEB.asientomovimientos.TXT_CUENTA_CONTABLE','asc')
                                            ->orderby('WEB.asientos.FEC_ASIENTO','asc')
                                            ->get();
            */
            $nombre = $this->rp_crear_nombre_diario($anio, $mes) . '.txt';
            $path = storage_path('diario/ple/' . $nombre);

            $empresa = Session::get('empresas_meta')->COD_EMPR;

            $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.LISTAR_FORMATO_ASIENTOS_DIARIO_MAYOR @COD_PERIODO = ?,
                                                                        @COD_EMPRESA = ?, @IND_LIBRO = ?');

            $stmt->bindParam(1, $periodo_id, PDO::PARAM_STR);
            $stmt->bindParam(2, $empresa, PDO::PARAM_STR);
            $stmt->bindParam(3, $libro_id, PDO::PARAM_STR);
            $stmt->execute();

            $listaasiento = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $lista_asiento = $this->rp_archivo_ple_diario_nuevo($anio, $mes, $listaasiento, $nombre, $path);

            $total_paginacion = count($listaasiento) / 10000;
            $paginacion_manual = intval($total_paginacion);

            $lista_asiento = array_splice($listaasiento, $inicio, $fin);

            $stack = array('0 - 9999');

            for ($i = 1; $i <= $paginacion_manual; $i++) {
                $inicio = 10000 * $i;
                $fin = $inicio + 9999;
                $cadena = $inicio . ' - ' . $fin;
                array_push($stack, $cadena);
            }

            $funcion = $this;

            return View::make('reporte/ajax/alistadiario',
                [
                    'lista_asiento' => $lista_asiento,
                    'idopcion' => $idopcion,
                    'funcion' => $funcion,
                    'ajax' => true,
                    'combo_stack' => $stack,
                    'stack' => $paginacion_envio
                ]);
        }

        if ($libro_id == 'LM') {

            /*
            $listaasiento 		= 	WEBAsiento::join('WEB.asientomovimientos', 'WEB.asientomovimientos.COD_ASIENTO', '=', 'WEB.asientos.COD_ASIENTO')
                                            ->where('WEB.asientos.COD_PERIODO','=',$periodo_id)
                                            ->where('WEB.asientos.COD_EMPR','=',Session::get('empresas_meta')->COD_EMPR)
                                            //->where('WEB.asientos.COD_ASIENTO','=','ICCHAC0000002607')
                                            ->where('WEB.asientos.COD_CATEGORIA_ESTADO_ASIENTO','=','IACHTE0000000025')
                                            ->orderby('WEB.asientomovimientos.TXT_CUENTA_CONTABLE','asc')
                                            ->orderby('WEB.asientos.FEC_ASIENTO','asc')
                                            ->get();
    */
            $nombre = $this->rp_crear_nombre_mayor($anio, $mes) . '.txt';
            $path = storage_path('diario/ple/' . $nombre);

            $empresa = Session::get('empresas_meta')->COD_EMPR;

            $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.LISTAR_FORMATO_ASIENTOS_DIARIO_MAYOR @COD_PERIODO = ?,
                                                                        @COD_EMPRESA = ?, @IND_LIBRO = ?');

            $stmt->bindParam(1, $periodo_id, PDO::PARAM_STR);
            $stmt->bindParam(2, $empresa, PDO::PARAM_STR);
            $stmt->bindParam(3, $libro_id, PDO::PARAM_STR);
            $stmt->execute();

            $listaasiento = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $lista_asiento = $this->rp_archivo_ple_mayor_nuevo($anio, $mes, $listaasiento, $nombre, $path);

            $total_paginacion = count($listaasiento) / 10000;
            $paginacion_manual = intval($total_paginacion);

            $lista_asiento = array_splice($listaasiento, $inicio, $fin);

            $stack = array('0 - 9999');

            for ($i = 1; $i <= $paginacion_manual; $i++) {
                $inicio = 10000 * $i;
                $fin = $inicio + 9999;
                $cadena = $inicio . ' - ' . $fin;
                array_push($stack, $cadena);
            }

            $funcion = $this;

            return View::make('reporte/ajax/alistamayor',
                [
                    'lista_asiento' => $lista_asiento,
                    'idopcion' => $idopcion,
                    'funcion' => $funcion,
                    'ajax' => true,
                    'combo_stack' => $stack,
                    'stack' => $paginacion_envio
                ]);


        }


        if ($libro_id == 'PC') {

            /*
            $listaasiento 	= 	$this->pc_lista_cuentas_contable(Session::get('empresas_meta')->COD_EMPR,$anio);
    */
            $nombre = $this->rp_crear_nombre_plan_contable($anio, $mes) . '.txt';
            $path = storage_path('diario/ple/' . $nombre);

            $empresa = Session::get('empresas_meta')->COD_EMPR;

            $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.LISTAR_FORMATO_ASIENTOS_DIARIO_MAYOR @COD_PERIODO = ?,
                                                                        @COD_EMPRESA = ?, @IND_LIBRO = ?');

            $stmt->bindParam(1, $periodo_id, PDO::PARAM_STR);
            $stmt->bindParam(2, $empresa, PDO::PARAM_STR);
            $stmt->bindParam(3, $libro_id, PDO::PARAM_STR);
            $stmt->execute();

            $listaasiento = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $lista_asiento = $this->rp_archivo_ple_plan_contable_nuevo($anio, $mes, $listaasiento, $nombre, $path, $periodo);

            $total_paginacion = count($listaasiento) / 10000;
            $paginacion_manual = intval($total_paginacion);

            $lista_asiento = array_splice($listaasiento, $inicio, $fin);

            $stack = array('0 - 9999');

            for ($i = 1; $i <= $paginacion_manual; $i++) {
                $inicio = 10000 * $i;
                $fin = $inicio + 9999;
                $cadena = $inicio . ' - ' . $fin;
                array_push($stack, $cadena);
            }

            $funcion = $this;

            return View::make('reporte/ajax/alistaplancontable',
                [
                    'lista_asiento' => $lista_asiento,
                    'idopcion' => $idopcion,
                    'funcion' => $funcion,
                    'ajax' => true,
                    'combo_stack' => $stack,
                    'stack' => $paginacion_envio
                ]);


        }

    }

    private function agregarUsuarioAprobacionAsientos($listaasiento)
    {
        if (empty($listaasiento)) {
            return $listaasiento;
        }

        $userMap = [];

        // 1. Cargar usuarios de 'users' en memoria
        $allUsers = DB::table('users')->get(['id', 'name', 'nombre']);
        foreach ($allUsers as $u) {
            $fullName = !empty(trim($u->nombre)) ? trim($u->nombre) : trim($u->name);
            if (!empty($u->name)) {
                $userMap[trim($u->name)] = $fullName;
            }
            if (!empty($u->id)) {
                $userMap[trim($u->id)] = $fullName;
            }
        }

        // 2. Cargar usuarios de 'SGD.USUARIO' en memoria
        $allSgd = DB::table('SGD.USUARIO')->get(['COD_USUARIO', 'NOM_USUARIO', 'NOM_TRABAJADOR']);
        foreach ($allSgd as $u) {
            $fullName = !empty(trim($u->NOM_TRABAJADOR)) ? trim($u->NOM_TRABAJADOR) : trim($u->NOM_USUARIO);
            if (!empty($u->COD_USUARIO) && !isset($userMap[trim($u->COD_USUARIO)])) {
                $userMap[trim($u->COD_USUARIO)] = $fullName;
            }
            if (!empty($u->NOM_USUARIO) && !isset($userMap[trim($u->NOM_USUARIO)])) {
                $userMap[trim($u->NOM_USUARIO)] = $fullName;
            }
        }

        $codAsientos = [];
        foreach ($listaasiento as $item) {
            if (empty($item['COD_USUARIO_CREA_AUD']) && !empty($item['COD_ASIENTO'])) {
                $codAsientos[] = trim($item['COD_ASIENTO']);
            }
        }

        $asientosUserCodes = [];
        if (!empty($codAsientos)) {
            $codAsientos = array_values(array_unique($codAsientos));
            foreach (array_chunk($codAsientos, 1000) as $chunkAsientos) {
                $rawAsientosUserCodes = DB::table(DB::raw('[WEB].[asientos] WITH (NOLOCK)'))
                    ->whereIn('COD_ASIENTO', $chunkAsientos)
                    ->pluck('COD_USUARIO_CREA_AUD', 'COD_ASIENTO')
                    ->toArray();

                foreach ($rawAsientosUserCodes as $codAsiento => $codUsuario) {
                    $asientosUserCodes[trim($codAsiento)] = trim($codUsuario);
                }
            }
        }

        foreach ($listaasiento as &$item) {
            $asientoId = !empty($item['COD_ASIENTO']) ? trim($item['COD_ASIENTO']) : null;
            $rawCode = !empty($item['COD_USUARIO_CREA_AUD']) ? $item['COD_USUARIO_CREA_AUD'] : ($asientosUserCodes[$asientoId] ?? null);
            $userCode = !empty($rawCode) ? trim($rawCode) : '';

            $item['USUARIO_APROBACION'] = isset($userMap[$userCode]) ? $userMap[$userCode] : $userCode;
        }

        return $listaasiento;
    }

    public function actionAjaxBuscarReportesContabilidadOperativo(Request $request)
    {

        set_time_limit(0);
        ini_set("memory_limit", -1);
        ini_set('max_execution_time', 0);

        $reporte_id = $request['reporte_id'];
        $periodo_inicio_id = $request['periodo_inicio_id'];
        $periodo_fin_id = $request['periodo_fin_id'];
        $idopcion = $request['idopcion'];

        $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC [WEB].[REPORTES_CONTABILIDAD_ASIENTOS_OPERATIVO] @COD_PERIODO = ?, 
                                                                                                                                  @COD_PERIODO_FIN = ?,
                                                                                                                                  @IND_REPORTE = ?');
        $stmt->bindParam(1, $periodo_inicio_id, PDO::PARAM_STR);
        $stmt->bindParam(2, $periodo_fin_id, PDO::PARAM_STR);
        $stmt->bindParam(3, $reporte_id, PDO::PARAM_STR);
        $stmt->execute();

        $listaasiento = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if ($reporte_id == '0') {
            $listaasiento = $this->agregarUsuarioAprobacionAsientos($listaasiento);
        }

        $funcion = $this;

        // Mapeo de las vistas según el reporte_id
        $vistas = [
            '0' => 'reporte/ajax/alistareportescontabilidadoperativo',
            '1' => 'reporte/ajax/alistareportescontabilidadoperativorh',
            '2' => 'reporte/ajax/alistareportescontabilidadoperativorev',
            '3' => 'reporte/ajax/alistareportescontabilidadoperativoventa',
            '4' => 'reporte/ajax/alistareportescontabilidadoperativobalance',
            '5' => 'reporte/ajax/alistareportescontabilidadoperativoconsolidado',
        ];

        // Verificar si el ID existe en el arreglo
        if (array_key_exists($reporte_id, $vistas)) {
            return View::make($vistas[$reporte_id], [
                'lista_asiento' => $listaasiento,
                'idopcion' => $idopcion,
                'funcion' => $funcion,
                'ajax' => true,
            ]);
        }

        // Caso por defecto si el ID no existe
        return response()->json(['error' => 'ID de reporte no válido'], 400);

    }

    public function actionGestionAnalisisGastos($idopcion)
    {

        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Ver');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/
        View::share('titulo', 'Análisis de Gastos Mensual');;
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

        $funcion = $this;
        $lista_situacion_fin = array();


        return View::make('reporte/analisisgastos',
            [
                'combo_anio_pc' => $combo_anio_pc,
                'combo_periodo' => $combo_periodo,
                'anio' => $anio,
                'sel_periodo' => $sel_periodo,
                'idopcion' => $idopcion,
                'funcion' => $funcion,
                'combo_nivel_pc' => $combo_nivel_pc,
                'combo_cuenta' => $combo_cuenta,
                'defecto_nivel' => $defecto_nivel,
                'defecto_cuenta' => $defecto_cuenta,
                'lista_situacion_fin' => $lista_situacion_fin,
            ]);
    }

    public function actionAjaxComboCuentaContableNivelGastos(Request $request)
    {
        $nivel = $request['nivel'];
        $anio = $this->anio;
        $combo_cuenta = $this->pc_array_nro_cuentas_nombre_xnivel(Session::get('empresas_meta')->COD_EMPR, $nivel, $anio);
        $defecto_cuenta = '';

        return View::make('plancontable/combo/cnrocuentanombredoble',
            [
                'combo_cuenta' => $combo_cuenta,
                'defecto_cuenta' => $defecto_cuenta,
                'ajax' => true,
            ]);
    }

    public function actionAjaxListarAnalisisGastosTabla(Request $request)
    {
        set_time_limit(0);
        ini_set("memory_limit", -1);
        ini_set('max_execution_time', 0);

        $anio = $request['anio'];
        $periodo_inicio_id = $request['periodo_inicio_id'];
        $idopcion = $request['idopcion'];
        $periodo_fin_id = $request['periodo_fin_id'];
        $cuenta_contable_id = $request['cuenta_contable_id'];
        $cuenta_contable_fin_id = $request['cuenta_contable_fin_id'];
        $ind_reporte = 6;
        $cod_empresa = Session::get('empresas_meta')->COD_EMPR;

        $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC [WEB].[REPORTES_CONTABILIDAD_ASIENTOS_OPERATIVO] @COD_PERIODO = ?,
                                                                                                                                     @COD_PERIODO_FIN = ?,
                                                                                                                                     @IND_REPORTE = ?,
                                                                                                                                     @COD_CUENTA_INI = ?,
                                                                                                                                     @COD_CUENTA_FIN = ?,
                                                                                                                                     @COD_ANIO = ?,
                                                                                                                                     @COD_EMPRESA = ?');
        $stmt->bindParam(1, $periodo_inicio_id, PDO::PARAM_STR);
        $stmt->bindParam(2, $periodo_fin_id, PDO::PARAM_STR);
        $stmt->bindParam(3, $ind_reporte, PDO::PARAM_STR);
        $stmt->bindParam(4, $cuenta_contable_id, PDO::PARAM_STR);
        $stmt->bindParam(5, $cuenta_contable_fin_id, PDO::PARAM_STR);
        $stmt->bindParam(6, $anio, PDO::PARAM_STR);
        $stmt->bindParam(7, $cod_empresa, PDO::PARAM_STR);
        $stmt->execute();

        $listaasiento = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $headers = array_keys((array)$listaasiento[0]);

        $funcion = $this;

        return View::make('reporte/ajax/alistaanalisisgastos', [
            'lista_asiento' => $listaasiento,
            'headers' => $headers,
            'idopcion' => $idopcion,
            'funcion' => $funcion,
            'ajax' => true,
        ]);
    }

    public function actionAjaxListarAnalisisGastos(Request $request)
    {

        set_time_limit(0);
        ini_set("memory_limit", -1);
        ini_set('max_execution_time', 0);

        $titulo = '';
        $anio = $request['anio'];
        $periodo_inicio_id = $request['periodo_inicio_id'];
        $idopcion = $request['idopcion'];
        $periodo_fin_id = $request['periodo_fin_id'];
        $cuenta_contable_id = $request['cuenta_contable_id'];
        $cuenta_contable_fin_id = $request['cuenta_contable_fin_id'];
        $ind_reporte = 6;
        $cod_empresa = Session::get('empresas_meta')->COD_EMPR;
        $empresa = Session::get('empresas_meta')->NOM_EMPR;

        $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC [WEB].[REPORTES_CONTABILIDAD_ASIENTOS_OPERATIVO] @COD_PERIODO = ?,
                                                                                                                                     @COD_PERIODO_FIN = ?,
                                                                                                                                     @IND_REPORTE = ?,
                                                                                                                                     @COD_CUENTA_INI = ?,
                                                                                                                                     @COD_CUENTA_FIN = ?,
                                                                                                                                     @COD_ANIO = ?,
                                                                                                                                     @COD_EMPRESA = ?');
        $stmt->bindParam(1, $periodo_inicio_id, PDO::PARAM_STR);
        $stmt->bindParam(2, $periodo_fin_id, PDO::PARAM_STR);
        $stmt->bindParam(3, $ind_reporte, PDO::PARAM_STR);
        $stmt->bindParam(4, $cuenta_contable_id, PDO::PARAM_STR);
        $stmt->bindParam(5, $cuenta_contable_fin_id, PDO::PARAM_STR);
        $stmt->bindParam(6, $anio, PDO::PARAM_STR);
        $stmt->bindParam(7, $cod_empresa, PDO::PARAM_STR);
        $stmt->execute();

        $listaasiento = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $headers = array_keys((array)$listaasiento[0]);

        $funcion = $this;

        $nombre = 'REPORTEGASTOSMENSUALES(' . $empresa . ')';

        $periodo = CONPeriodo::where('COD_PERIODO', '=', $periodo_inicio_id)->first();
        $periodo_fin = CONPeriodo::where('COD_PERIODO', '=', $periodo_fin_id)->first();

        // Mapeo de las vistas según el reporte_id
        $letras = [
            '0' => 'D',
            '1' => 'E',
            '2' => 'F',
            '3' => 'G',
            '4' => 'H',
            '5' => 'I',
            '6' => 'J',
            '7' => 'K',
            '8' => 'L',
            '9' => 'M',
            '10' => 'N',
            '11' => 'O',
        ];

        $letra = 'C:' . $letras[$periodo_fin->COD_MES - $periodo->COD_MES];
        $letra_b = 'C2:' . $letras[$periodo_fin->COD_MES - $periodo->COD_MES] . '2';

        $format = array(
            $letra => '#,##0.00',
            $letra_b => '@',
        );

        $titulo = $empresa . ' - ANÁLISIS DE ASTOS MENSUAL DE LOS PERIODOS ' . str_pad($periodo->COD_MES, 2, '0', STR_PAD_LEFT) . $periodo->COD_ANIO . ' AL ' . str_pad($periodo_fin->COD_MES, 2, '0', STR_PAD_LEFT) . $periodo_fin->COD_ANIO;

        // Mapeo de las vistas según el reporte_id
        $vistas = [
            '0' => 'reporte/excel/alistareportescontabilidadoperativo',
            '1' => 'reporte/excel/alistareportescontabilidadoperativorh',
            '2' => 'reporte/excel/alistareportescontabilidadoperativorev',
            '3' => 'reporte/excel/alistareportescontabilidadoperativoventa',
            '4' => 'reporte/excel/alistareportescontabilidadoperativobalance',
            '5' => 'reporte/excel/alistareportescontabilidadoperativoconsolidado',
            '6' => 'reporte/excel/alistaanalisisgastos',
        ];

        // Verificar si el ID existe en el arreglo
        if (array_key_exists($ind_reporte, $vistas)) {
            ob_end_clean();
            Excel::create($nombre, function ($excel) use ($listaasiento, $periodo, $titulo, $vistas, $ind_reporte, $format, $headers, $periodo_fin) {
                $excel->sheet(str_pad($periodo->COD_MES, 2, '0', STR_PAD_LEFT) . $periodo->COD_ANIO . '-' . str_pad($periodo_fin->COD_MES, 2, '0', STR_PAD_LEFT) . $periodo_fin->COD_ANIO, function ($sheet) use ($listaasiento, $periodo, $titulo, $vistas, $ind_reporte, $format, $headers) {
                    $sheet->setStyle(array(
                        'font' => array(
                            'name' => 'Calibri',
                            'size' => 9
                        )
                    ));
                    $sheet->setColumnFormat($format);
                    $sheet->loadView($vistas[$ind_reporte])->with('lista_asiento', $listaasiento)->with('headers', $headers)->with('titulo', $titulo);
                });
            })->export('xlsx');
        }

        // Caso por defecto si el ID no existe
        return response()->json(['error' => 'ID de reporte no válido'], 400);

    }

}
