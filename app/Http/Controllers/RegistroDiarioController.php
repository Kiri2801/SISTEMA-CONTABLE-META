<?php

namespace App\Http\Controllers;

use Box\Spout\Common\Entity\Style\Border;
use Box\Spout\Common\Entity\Style\CellAlignment;
use Box\Spout\Common\Entity\Style\Color;
use Box\Spout\Writer\Common\Creator\Style\BorderBuilder;
use Box\Spout\Writer\Common\Creator\Style\StyleBuilder;
use Box\Spout\Writer\Common\Creator\WriterEntityFactory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Response;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Crypt;
use App\Modelos\WEBCuentaContable;
use App\Modelos\WEBAsientoModelo;
use App\Modelos\WEBAsientoModeloDetalle;
use App\Modelos\WEBAsientoModeloReferencia;
use App\Modelos\WEBAsiento;
use App\Modelos\WEBAsientoMovimiento;


use App\Traits\GeneralesTraits;
use App\Traits\AsientoModeloTraits;
use App\Traits\PlanContableTraits;

use PDO;
use View;
use Session;
use Hashids;
use Nexmo;
use Keygen;


use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use Yajra\Datatables\Datatables;

class RegistroDiarioController extends Controller
{

    use GeneralesTraits;
    use AsientoModeloTraits;
    use PlanContableTraits;

    public function actionAsientoContableExcelXAsiento($cod_asiento, Request $request)
    {

        set_time_limit(0);

        $listaasiento = WEBAsiento::join('WEB.asientomovimientos', 'WEB.asientomovimientos.COD_ASIENTO', '=', 'WEB.asientos.COD_ASIENTO')
            ->orderBy('NRO_LINEA', 'asc')
            ->select('WEB.asientomovimientos.*', 'WEB.asientos.*', 'WEB.asientomovimientos.TXT_GLOSA AS GLOSA',
                'WEB.asientos.TXT_TIPO_REFERENCIA as TXT_TIPO_REFERENCIA_CAB')
            ->where('WEB.asientos.COD_ASIENTO', '=', $cod_asiento)
            ->get();

        $funcion = $this;
        $titulo = 'ASIENTO-CONTABLE-' . Session::get('empresas_meta')->NOM_EMPR;

        Excel::create($titulo, function ($excel) use ($funcion, $listaasiento) {
            $excel->sheet('asiento', function ($sheet) use ($funcion, $listaasiento) {
                $sheet->loadView('registrodiario/excel/listaasientocontable')->with('listaasiento', $listaasiento)
                    ->with('funcion', $funcion);
            });
        })->export('xls');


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
            WriterEntityFactory::createCell('TIPO OPERACIÓN'),
            WriterEntityFactory::createCell('FECHA'),
            WriterEntityFactory::createCell('N° REGISTRO'),
            WriterEntityFactory::createCell('DOCUMENTO'),
            WriterEntityFactory::createCell('ID REFERENCIA'),
            WriterEntityFactory::createCell('RAZÓN SOCIAL'),
            WriterEntityFactory::createCell('N° REFERENCIA'),
            WriterEntityFactory::createCell('NC / ND (REF. FACT.)'),
            WriterEntityFactory::createCell('N° DUA'),
            WriterEntityFactory::createCell('FECHA PAGO')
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
                WriterEntityFactory::createCell($item['TXT_CATEGORIA_TIPO_ASIENTO'], $style_general),
                WriterEntityFactory::createCell($item['FEC_ASIENTO'], $style_fecha),
                WriterEntityFactory::createCell($item['NRO_ASIENTO'], $style_general),
                WriterEntityFactory::createCell($item['DOCUMENTO'], $style_general),
                WriterEntityFactory::createCell($item['COD_ASIENTO'], $style_general),
                WriterEntityFactory::createCell($item['COD_ASIENTO'], $style_general),
                WriterEntityFactory::createCell($item['TXT_EMPR_CLI'], $style_general),
                WriterEntityFactory::createCell($item['NRO_REFERENCIA'], $style_general),
                WriterEntityFactory::createCell($item['REF_FACTURA'], $style_general),
                WriterEntityFactory::createCell($item['NRO_DUA'], $style_general),
                WriterEntityFactory::createCell($item['FEC_PAGO'], $style_general)
            ];

            if ($item['IND_EXTORNO'] === '1') {
                $singleRow = WriterEntityFactory::createRow($cells, $style_error);
            } else if ($item['IND_ANULADO'] === '1') {
                $singleRow = WriterEntityFactory::createRow($cells, $style_error);
            } else {
                $singleRow = WriterEntityFactory::createRow($cells, $style_sin_error);
            }
            $writer->addRow($singleRow);
        }

        $writer->close();

    }

    public function actionAjaxDescargarAsientoContableRD(Request $request)
    {


//        set_time_limit(0);

//        $anio = $request['anio'];
//        $tipo_asiento_id = $request['tipo_asiento_id'];
//        $periodo_id = $request['periodo_id'];
//        $idopcion = $request['idopcion'];

//        $listaasiento = WEBAsiento::join('WEB.asientomovimientos', 'WEB.asientomovimientos.COD_ASIENTO', '=', 'WEB.asientos.COD_ASIENTO')
//            ->leftJoin('STD.EMPRESA', 'STD.EMPRESA.COD_EMPR', '=', 'WEB.asientos.COD_EMPR_CLI')
//            ->where('WEB.asientos.COD_PERIODO', '=', $periodo_id)
//            ->where('WEB.asientos.COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
//            ->where('WEB.asientos.COD_CATEGORIA_ESTADO_ASIENTO', '=', 'IACHTE0000000025')
//            ->where('WEB.asientos.COD_CATEGORIA_TIPO_ASIENTO', '=', $tipo_asiento_id)
//            ->select('WEB.asientomovimientos.*', 'WEB.asientos.*', 'WEB.asientomovimientos.TXT_GLOSA AS GLOSA')
//            ->orderby('WEB.asientos.COD_ASIENTO', 'asc')
//            ->orderby('WEB.asientomovimientos.NRO_LINEA', 'asc')
//            ->get();


//        $funcion = $this;
//        $titulo = 'ASIENTO-CONTABLE-' . Session::get('empresas_meta')->NOM_EMPR;

//        Excel::create($titulo, function ($excel) use ($funcion, $listaasiento) {
//            $excel->sheet('asiento', function ($sheet) use ($funcion, $listaasiento) {
//                $sheet->loadView('registrodiario/excel/listaasientocontable')->with('listaasiento', $listaasiento)
//                    ->with('funcion', $funcion);
//            });
//        })->export('xls');

        set_time_limit(0);
        ini_set("memory_limit", -1);
        ini_set('max_execution_time', 0);

        $tipo_asiento_id = $request['tipo_asiento_id'];
        $anio = $request['anio'];
        $periodo_id = $request['periodo_id'];
        $periodo_fin_id = $request['periodo_fin_id'];
        $cod_empresa = Session::get('empresas_meta')->COD_EMPR;
        $cod_estado = 'IACHTE0000000025';
        $funcion = $this;
        $dia = $request['dia'];
        $tipo_documento = $request['tipo_documento'];
        $numero_comprobante = $request['numero_comprobante'];
        $codigo_documento = $request['codigo_documento'];
        $cuenta = $request['cuenta'];
        if (strpos($numero_comprobante, '-') !== false) {
            list($serie, $numero) = explode('-', $numero_comprobante);
        }

        if(!isset($periodo_fin_id)){
            $periodo_fin_id = "";
        }

        if ($tipo_asiento_id == 'TODO' OR $tipo_asiento_id == '') {
            /*
            $listaasiento = WEBAsiento::join('CON.PERIODO as PER', 'PER.COD_PERIODO', '=', 'WEB.asientos.COD_PERIODO')
                ->where('WEB.asientos.COD_PERIODO', '=', $periodo_id)
                ->where('WEB.asientos.COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
                ->where('WEB.asientos.COD_CATEGORIA_ESTADO_ASIENTO', '=', 'IACHTE0000000025')
                //->where('WEB.asientos.COD_CATEGORIA_TIPO_ASIENTO', '=', $tipo_asiento_id)
                ->select('WEB.asientos.*', 'PER.TXT_NOMBRE'
                    , 'PER.COD_ANIO'
                    , 'PER.COD_MES'
                )//->OrdFecha($tipo_asiento_id)
                ->orderBy('WEB.asientos.COD_PERIODO', 'ASC')
                ->get();
            */
            $tipo_asiento_id = '';
            $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.OBTENER_ASIENTOS_DIARIO @COD_TIPO_ASIENTO = ?,
                                                                        @COD_EMPR = ?,
                                                                        @COD_PERIODO = ?,
                                                                        @COD_ESTADO_ASIENTO = ?,
                                                                        @NRO_SERIE = ?,
                                                                        @NRO_DOC = ?,
                                                                        @COD_DOCUMENTO = ?,
                                                                        @TIPO_DOCUMENTO = ?,
                                                                        @CUENTA = ?,
                                                                        @DIA = ?,
                                                                        @COD_PERIODO_FIN = ?');

            $stmt->bindParam(1, $tipo_asiento_id, PDO::PARAM_STR);
            $stmt->bindParam(2, $cod_empresa, PDO::PARAM_STR);
            $stmt->bindParam(3, $periodo_id, PDO::PARAM_STR);
            $stmt->bindParam(4, $cod_estado, PDO::PARAM_STR);
            $stmt->bindParam(5, $serie, PDO::PARAM_STR);
            $stmt->bindParam(6, $numero, PDO::PARAM_STR);
            $stmt->bindParam(7, $codigo_documento, PDO::PARAM_STR);
            $stmt->bindParam(8, $tipo_documento, PDO::PARAM_STR);
            $stmt->bindParam(9, $cuenta, PDO::PARAM_STR);
            $stmt->bindParam(10, $dia, PDO::PARAM_STR);
            $stmt->bindParam(11, $periodo_fin_id, PDO::PARAM_STR);
            $stmt->execute();

            $listaasiento = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } else {
            /*
            $listaasiento = WEBAsiento::join('CON.PERIODO as PER', 'PER.COD_PERIODO', '=', 'WEB.asientos.COD_PERIODO')
                ->where('WEB.asientos.COD_PERIODO', '=', $periodo_id)
                ->where('WEB.asientos.COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
                ->where('WEB.asientos.COD_CATEGORIA_ESTADO_ASIENTO', '=', 'IACHTE0000000025')
                ->where('WEB.asientos.COD_CATEGORIA_TIPO_ASIENTO', '=', $tipo_asiento_id)
                ->select('WEB.asientos.*', 'PER.TXT_NOMBRE'
                    , 'PER.COD_ANIO'
                    , 'PER.COD_MES'
                )
                //->OrdFecha($tipo_asiento_id)
                ->orderBy('WEB.asientos.COD_PERIODO', 'ASC')
                ->get();*/

            $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.OBTENER_ASIENTOS_DIARIO @COD_TIPO_ASIENTO = ?,
                                                                        @COD_EMPR = ?,
                                                                        @COD_PERIODO = ?,
                                                                        @COD_ESTADO_ASIENTO = ?,
                                                                        @NRO_SERIE = ?,
                                                                        @NRO_DOC = ?,
                                                                        @COD_DOCUMENTO = ?,
                                                                        @TIPO_DOCUMENTO = ?,
                                                                        @CUENTA = ?,
                                                                        @DIA = ?,
                                                                        @COD_PERIODO_FIN = ?');

            $stmt->bindParam(1, $tipo_asiento_id, PDO::PARAM_STR);
            $stmt->bindParam(2, $cod_empresa, PDO::PARAM_STR);
            $stmt->bindParam(3, $periodo_id, PDO::PARAM_STR);
            $stmt->bindParam(4, $cod_estado, PDO::PARAM_STR);
            $stmt->bindParam(5, $serie, PDO::PARAM_STR);
            $stmt->bindParam(6, $numero, PDO::PARAM_STR);
            $stmt->bindParam(7, $codigo_documento, PDO::PARAM_STR);
            $stmt->bindParam(8, $tipo_documento, PDO::PARAM_STR);
            $stmt->bindParam(9, $cuenta, PDO::PARAM_STR);
            $stmt->bindParam(10, $dia, PDO::PARAM_STR);
            $stmt->bindParam(11, $periodo_fin_id, PDO::PARAM_STR);
            $stmt->execute();

            $listaasiento = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
        //dd($listaasiento);

        $nombre = 'ReporteDiario.xlsx';
        $path = storage_path('diario/exportar/' . $nombre);

        $this->llenarexcel($path, $listaasiento);

        if (file_exists($path)) {
            return Response::download($path);
        }

    }


    public function actionAjaxDescargarAsientoContable(Request $request)
    {


        set_time_limit(0);

        $anio = $request['anio'];
        $tipo_asiento_id = $request['tipo_asiento_id'];
        $periodo_id = $request['periodo_id'];
        $idopcion = $request['idopcion'];

        $listaasiento = WEBAsiento::join('WEB.asientomovimientos', 'WEB.asientomovimientos.COD_ASIENTO', '=', 'WEB.asientos.COD_ASIENTO')
            ->where('WEB.asientos.COD_PERIODO', '=', $periodo_id)
            ->where('WEB.asientos.COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
            ->where('WEB.asientos.COD_CATEGORIA_ESTADO_ASIENTO', '=', 'IACHTE0000000025')
            ->where('WEB.asientos.COD_CATEGORIA_TIPO_ASIENTO', '=', $tipo_asiento_id)
            ->OrdFecha($tipo_asiento_id)
            ->get();

        $funcion = $this;
        $titulo = 'ASIENTO-CONTABLE-' . Session::get('empresas_meta')->NOM_EMPR;


        Excel::create($titulo, function ($excel) use ($funcion, $listaasiento) {
            $excel->sheet('asiento', function ($sheet) use ($funcion, $listaasiento) {
                $sheet->loadView('registrodiario/excel/listaasientocontable')->with('listaasiento', $listaasiento)
                    ->with('funcion', $funcion);
            });
        })->export('xls');


    }


    public function actionListarRegistroDiario($idopcion)
    {

        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Ver');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/
        View::share('titulo', 'Asientos Contables');
        $sel_tipo_asiento = '';
        $sel_periodo = '';
        $anio = $this->anio;
        $array_anio_pc = $this->pc_array_anio_cuentas_contable(Session::get('empresas_meta')->COD_EMPR);
        $combo_anio_pc = $this->gn_generacion_combo_array('Seleccione año', '', $array_anio_pc);
        $combo_tipo_asiento = $this->gn_generacion_combo_categoria_tipo('TIPO_ASIENTO', 'Seleccione tipo libro', 'TODO');
        $combo_periodo = $this->gn_combo_periodo_xanio_xempresa($anio, Session::get('empresas_meta')->COD_EMPR, '', 'Seleccione periodo');
        $listaasiento = array();
        $array_anio_pc = $this->pc_array_anio_cuentas_contable(Session::get('empresas_meta')->COD_EMPR);
        $combo_anio_pc = $this->gn_generacion_combo_array('Seleccione año', '', $array_anio_pc);

        $combo_moneda = $this->gn_generacion_combo_categoria('MONEDA', 'Seleccione moneda', '');
        $combo_tipo_documento = $this->gn_generacion_combo_tipo_documento_sunat('STD.TIPO_DOCUMENTO', 'COD_TIPO_DOCUMENTO', 'TXT_TIPO_DOCUMENTO', 'Seleccione tipo documento', '');

        $anio_defecto = date('Y');
        $mes_defecto = date('m');

        $array_periodo_pc = $this->gn_periodo_actual_xanio_xempresa($anio_defecto, $mes_defecto, Session::get('empresas_meta')->COD_EMPR);
        $combo_periodo = $this->gn_combo_periodo_xanio_xempresa($anio_defecto, Session::get('empresas_meta')->COD_EMPR, '', 'Seleccione periodo');
        $periodo_defecto = $array_periodo_pc->COD_PERIODO;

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

        return View::make('registrodiario/listaregistrodiario',
            [
                'listaasiento' => $listaasiento,
                'combo_tipo_asiento' => $combo_tipo_asiento,
                'combo_anio_pc' => $combo_anio_pc,
                'combo_periodo' => $combo_periodo,
                'anio' => $anio,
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
                'sel_tipo_asiento' => $sel_tipo_asiento,
                'sel_periodo' => $sel_periodo,
                'idopcion' => $idopcion,
                'funcion' => $funcion,
                'ajax' => true,
            ]);
    }


    public function actionAjaxComboPeriodoAnioEmpresa(Request $request)
    {


        $anio = $request['anio'];
        $combo_periodo = $this->gn_combo_periodo_xanio_xempresa($anio, Session::get('empresas_meta')->COD_EMPR, '', 'Seleccione periodo');
        $sel_periodo = '';
        $funcion = $this;

        return View::make('general/combo/cperiodo',
            [

                'combo_periodo' => $combo_periodo,
                'sel_periodo' => $sel_periodo,
                'ajax' => true,
            ]);
    }

    public function actionAjaxComboPeriodoAnioEmpresaGC(Request $request)
    {


        $anio = $request['anio'];
        $combo_periodo = $this->gn_combo_periodo_xanio_xempresa($anio, Session::get('empresas_meta')->COD_EMPR, '', 'Seleccione periodo');
        $sel_periodo = '';
        $funcion = $this;

        return View::make('general/combo/cperiodogc',
            [

                'combo_periodo' => $combo_periodo,
                'sel_periodo' => $sel_periodo,
                'ajax' => true,
            ]);
    }

    public function actionAjaxRegistroDiarioBuscar(Request $request)
    {

        /*
        $tipo_asiento_id = $request['tipo_asiento_id'];
        $anio = $request['anio'];
        $periodo_id = $request['periodo_id'];
        $cod_empresa = Session::get('empresas_meta')->COD_EMPR;
        $cod_estado = 'IACHTE0000000025';*/

        //if ($tipo_asiento_id = 'TODO') {
        /*
        $listaasiento = WEBAsiento::join('CON.PERIODO as PER', 'PER.COD_PERIODO', '=', 'WEB.asientos.COD_PERIODO')
            ->where('WEB.asientos.COD_PERIODO', '=', $periodo_id)
            ->where('WEB.asientos.COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
            ->where('WEB.asientos.COD_CATEGORIA_ESTADO_ASIENTO', '=', 'IACHTE0000000025')
            //->where('WEB.asientos.COD_CATEGORIA_TIPO_ASIENTO', '=', $tipo_asiento_id)
            ->select('WEB.asientos.*', 'PER.TXT_NOMBRE')
            //->OrdFecha($tipo_asiento_id)
            ->orderBy('WEB.asientos.COD_PERIODO', 'ASC')
            ->get();*/
        /*
        $tipo_asiento_id = '';
        $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.OBTENER_ASIENTOS_DIARIO @COD_TIPO_ASIENTO = ?,
                                                                    @COD_EMPR = ?,
                                                                    @COD_PERIODO = ?,
                                                                    @COD_ESTADO_ASIENTO = ?');

        $stmt->bindParam(1, $tipo_asiento_id, PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_empresa, PDO::PARAM_STR);
        $stmt->bindParam(3, $periodo_id, PDO::PARAM_STR);
        $stmt->bindParam(4, $cod_estado, PDO::PARAM_STR);
        $stmt->execute();

        $listaasiento = $stmt->fetchAll(PDO::FETCH_ASSOC);*/
        //} else {
        /*
        $listaasiento = WEBAsiento::join('CON.PERIODO as PER', 'PER.COD_PERIODO', '=', 'WEB.asientos.COD_PERIODO')
            ->where('WEB.asientos.COD_PERIODO', '=', $periodo_id)
            ->where('WEB.asientos.COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
            ->where('WEB.asientos.COD_CATEGORIA_ESTADO_ASIENTO', '=', 'IACHTE0000000025')
            ->where('WEB.asientos.COD_CATEGORIA_TIPO_ASIENTO', '=', $tipo_asiento_id)
            ->select('WEB.asientos.*', 'PER.TXT_NOMBRE')
            //->OrdFecha($tipo_asiento_id)
            ->orderBy('WEB.asientos.COD_PERIODO', 'ASC')
            ->get();*/
        /*$stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.OBTENER_ASIENTOS_DIARIO @COD_TIPO_ASIENTO = ?,
                                                                    @COD_EMPR = ?,
                                                                    @COD_PERIODO = ?,
                                                                    @COD_ESTADO_ASIENTO = ?');

        $stmt->bindParam(1, $tipo_asiento_id, PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_empresa, PDO::PARAM_STR);
        $stmt->bindParam(3, $periodo_id, PDO::PARAM_STR);
        $stmt->bindParam(4, $cod_estado, PDO::PARAM_STR);
        $stmt->execute();

        $listaasiento = $stmt->fetchAll(PDO::FETCH_ASSOC);*/
        //}
        //dd($listaasiento);

//        set_time_limit(0);
//        ini_set("memory_limit", -1);
//        ini_set('max_execution_time', 0);
//
//        $tipo_asiento_id = $request['tipo_asiento_id'];
//        $anio = $request['anio'];
//        $periodo_id = $request['periodo_id'];
//        $periodo_fin_id = $request['periodo_fin_id'];
//        $cod_empresa = Session::get('empresas_meta')->COD_EMPR;
//        $cod_estado = 'IACHTE0000000025';
//        $funcion = $this;
//        $dia = $request['dia'];
//        $tipo_documento = $request['tipo_documento'];
//        $numero_comprobante = $request['numero_comprobante'];
//        $codigo_documento = $request['codigo_documento'];
//        $cuenta = $request['cuenta'];
//        if (strpos($numero_comprobante, '-') !== false) {
//            list($serie, $numero) = explode('-', $numero_comprobante);
//        }
//
//        if(!isset($periodo_fin_id)){
//            $periodo_fin_id = "";
//        }
//
//        if ($tipo_asiento_id == 'TODO' OR $tipo_asiento_id == '') {
//            $tipo_asiento_id = '';
//            $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.OBTENER_ASIENTOS_DIARIO @COD_TIPO_ASIENTO = ?,
//                                                                        @COD_EMPR = ?,
//                                                                        @COD_PERIODO = ?,
//                                                                        @COD_ESTADO_ASIENTO = ?,
//                                                                        @NRO_SERIE = ?,
//                                                                        @NRO_DOC = ?,
//                                                                        @COD_DOCUMENTO = ?,
//                                                                        @TIPO_DOCUMENTO = ?,
//                                                                        @CUENTA = ?,
//                                                                        @DIA = ?,
//                                                                        @COD_PERIODO_FIN = ?');
//
//            $stmt->bindParam(1, $tipo_asiento_id, PDO::PARAM_STR);
//            $stmt->bindParam(2, $cod_empresa, PDO::PARAM_STR);
//            $stmt->bindParam(3, $periodo_id, PDO::PARAM_STR);
//            $stmt->bindParam(4, $cod_estado, PDO::PARAM_STR);
//            $stmt->bindParam(5, $serie, PDO::PARAM_STR);
//            $stmt->bindParam(6, $numero, PDO::PARAM_STR);
//            $stmt->bindParam(7, $codigo_documento, PDO::PARAM_STR);
//            $stmt->bindParam(8, $tipo_documento, PDO::PARAM_STR);
//            $stmt->bindParam(9, $cuenta, PDO::PARAM_STR);
//            $stmt->bindParam(10, $dia, PDO::PARAM_STR);
//            $stmt->bindParam(11, $periodo_fin_id, PDO::PARAM_STR);
//            $stmt->execute();
//
//            $listaasiento = $stmt->fetchAll(PDO::FETCH_ASSOC);
//        } else {
//            $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.OBTENER_ASIENTOS_DIARIO @COD_TIPO_ASIENTO = ?,
//                                                                        @COD_EMPR = ?,
//                                                                        @COD_PERIODO = ?,
//                                                                        @COD_ESTADO_ASIENTO = ?,
//                                                                        @NRO_SERIE = ?,
//                                                                        @NRO_DOC = ?,
//                                                                        @COD_DOCUMENTO = ?,
//                                                                        @TIPO_DOCUMENTO = ?,
//                                                                        @CUENTA = ?,
//                                                                        @DIA = ?,
//                                                                        @COD_PERIODO_FIN = ?');
//
//            $stmt->bindParam(1, $tipo_asiento_id, PDO::PARAM_STR);
//            $stmt->bindParam(2, $cod_empresa, PDO::PARAM_STR);
//            $stmt->bindParam(3, $periodo_id, PDO::PARAM_STR);
//            $stmt->bindParam(4, $cod_estado, PDO::PARAM_STR);
//            $stmt->bindParam(5, $serie, PDO::PARAM_STR);
//            $stmt->bindParam(6, $numero, PDO::PARAM_STR);
//            $stmt->bindParam(7, $codigo_documento, PDO::PARAM_STR);
//            $stmt->bindParam(8, $tipo_documento, PDO::PARAM_STR);
//            $stmt->bindParam(9, $cuenta, PDO::PARAM_STR);
//            $stmt->bindParam(10, $dia, PDO::PARAM_STR);
//            $stmt->bindParam(11, $periodo_fin_id, PDO::PARAM_STR);
//            $stmt->execute();
//
//            $listaasiento = $stmt->fetchAll(PDO::FETCH_ASSOC);
//        }
//        dd($listaasiento);

        $funcion = $this;

        return View::make('registrodiario/ajax/alistaregistrodiario',
            [
                //'listaasiento' => $listaasiento,
                'funcion' => $funcion,
                'ajax' => true,
            ]);

    }

    public function actionAjaxRegistroDiarioBuscarMovimiento(Request $request)
    {

        $funcion = $this;

        return View::make('registrodiario/ajax/alistaregistrodiariomovimiento',
            [
                //'listaasiento' => $listaasiento,
                'funcion' => $funcion,
                'ajax' => true,
            ]);

    }

    public function actionAjaxRegistroDiario(Request $request)
    {
        /*
		$tipo_asiento_id 		=   $request['tipo_asiento_id'];
		$anio 					=   $request['anio'];
		$periodo_id 			=   $request['periodo_id'];

        if($tipo_asiento_id = 'TODO'){
            $listaasiento = WEBAsiento::join('CON.PERIODO as PER', 'PER.COD_PERIODO', '=', 'WEB.asientos.COD_PERIODO')
                ->where('WEB.asientos.COD_PERIODO', '=', $periodo_id)
                ->where('WEB.asientos.COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
                ->where('WEB.asientos.COD_CATEGORIA_ESTADO_ASIENTO', '=', 'IACHTE0000000025')
                //->where('WEB.asientos.COD_CATEGORIA_TIPO_ASIENTO', '=', $tipo_asiento_id)
                ->select('WEB.asientos.*', 'PER.TXT_NOMBRE')
                //->OrdFecha($tipo_asiento_id)
                ->orderBy('WEB.asientos.COD_PERIODO','ASC')
                ->get();
        } else {
            $listaasiento = WEBAsiento::join('CON.PERIODO as PER', 'PER.COD_PERIODO', '=', 'WEB.asientos.COD_PERIODO')
                ->where('WEB.asientos.COD_PERIODO', '=', $periodo_id)
                ->where('WEB.asientos.COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
                ->where('WEB.asientos.COD_CATEGORIA_ESTADO_ASIENTO', '=', 'IACHTE0000000025')
                ->where('WEB.asientos.COD_CATEGORIA_TIPO_ASIENTO', '=', $tipo_asiento_id)
                ->select('WEB.asientos.*', 'PER.TXT_NOMBRE')
                //->OrdFecha($tipo_asiento_id)
                ->orderBy('WEB.asientos.COD_PERIODO','ASC')
                ->get();
        }
	    //dd($listaasiento);
		$funcion 				= 	$this;

		return View::make('registrodiario/ajax/alistaregistrodiario',
						 [

						 	'listaasiento'			=> $listaasiento,
						 	'funcion'				=> $funcion,
						 	'ajax' 					=> true,
						 ]);
        */
        set_time_limit(0);
        ini_set("memory_limit", -1);
        ini_set('max_execution_time', 0);

        $tipo_asiento_id = $request['tipo_asiento_id'];
        $anio = $request['anio'];
        $periodo_id = $request['periodo_id'];
        $periodo_fin_id = $request['periodo_fin_id'];
        $cod_empresa = Session::get('empresas_meta')->COD_EMPR;
        $cod_estado = 'IACHTE0000000025';
        $funcion = $this;
        $dia = $request['dia'];
        $tipo_documento = $request['tipo_documento'];
        $numero_comprobante = $request['numero_comprobante'];
        $codigo_documento = $request['codigo_documento'];
        $cuenta = $request['cuenta'];
        if (strpos($numero_comprobante, '-') !== false) {
            list($serie, $numero) = explode('-', $numero_comprobante);
        }

        if(!isset($periodo_fin_id)){
            $periodo_fin_id = "";
        }

        if ($tipo_asiento_id == 'TODO' OR $tipo_asiento_id == '') {
            /*
            $listaasiento = WEBAsiento::join('CON.PERIODO as PER', 'PER.COD_PERIODO', '=', 'WEB.asientos.COD_PERIODO')
                ->where('WEB.asientos.COD_PERIODO', '=', $periodo_id)
                ->where('WEB.asientos.COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
                ->where('WEB.asientos.COD_CATEGORIA_ESTADO_ASIENTO', '=', 'IACHTE0000000025')
                //->where('WEB.asientos.COD_CATEGORIA_TIPO_ASIENTO', '=', $tipo_asiento_id)
                ->select('WEB.asientos.*', 'PER.TXT_NOMBRE'
                    , 'PER.COD_ANIO'
                    , 'PER.COD_MES'
                )//->OrdFecha($tipo_asiento_id)
                ->orderBy('WEB.asientos.COD_PERIODO', 'ASC')
                ->get();
            */
            $tipo_asiento_id = '';
            $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.OBTENER_ASIENTOS_DIARIO @COD_TIPO_ASIENTO = ?,
                                                                        @COD_EMPR = ?,
                                                                        @COD_PERIODO = ?,
                                                                        @COD_ESTADO_ASIENTO = ?,
                                                                        @NRO_SERIE = ?,
                                                                        @NRO_DOC = ?,
                                                                        @COD_DOCUMENTO = ?,
                                                                        @TIPO_DOCUMENTO = ?,
                                                                        @CUENTA = ?,
                                                                        @DIA = ?,
                                                                        @COD_PERIODO_FIN = ?');

            $stmt->bindParam(1, $tipo_asiento_id, PDO::PARAM_STR);
            $stmt->bindParam(2, $cod_empresa, PDO::PARAM_STR);
            $stmt->bindParam(3, $periodo_id, PDO::PARAM_STR);
            $stmt->bindParam(4, $cod_estado, PDO::PARAM_STR);
            $stmt->bindParam(5, $serie, PDO::PARAM_STR);
            $stmt->bindParam(6, $numero, PDO::PARAM_STR);
            $stmt->bindParam(7, $codigo_documento, PDO::PARAM_STR);
            $stmt->bindParam(8, $tipo_documento, PDO::PARAM_STR);
            $stmt->bindParam(9, $cuenta, PDO::PARAM_STR);
            $stmt->bindParam(10, $dia, PDO::PARAM_STR);
            $stmt->bindParam(11, $periodo_fin_id, PDO::PARAM_STR);
            $stmt->execute();

            $listaasiento = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } else {
            /*
            $listaasiento = WEBAsiento::join('CON.PERIODO as PER', 'PER.COD_PERIODO', '=', 'WEB.asientos.COD_PERIODO')
                ->where('WEB.asientos.COD_PERIODO', '=', $periodo_id)
                ->where('WEB.asientos.COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
                ->where('WEB.asientos.COD_CATEGORIA_ESTADO_ASIENTO', '=', 'IACHTE0000000025')
                ->where('WEB.asientos.COD_CATEGORIA_TIPO_ASIENTO', '=', $tipo_asiento_id)
                ->select('WEB.asientos.*', 'PER.TXT_NOMBRE'
                    , 'PER.COD_ANIO'
                    , 'PER.COD_MES'
                )
                //->OrdFecha($tipo_asiento_id)
                ->orderBy('WEB.asientos.COD_PERIODO', 'ASC')
                ->get();*/

            $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.OBTENER_ASIENTOS_DIARIO @COD_TIPO_ASIENTO = ?,
                                                                        @COD_EMPR = ?,
                                                                        @COD_PERIODO = ?,
                                                                        @COD_ESTADO_ASIENTO = ?,
                                                                        @NRO_SERIE = ?,
                                                                        @NRO_DOC = ?,
                                                                        @COD_DOCUMENTO = ?,
                                                                        @TIPO_DOCUMENTO = ?,
                                                                        @CUENTA = ?,
                                                                        @DIA = ?,
                                                                        @COD_PERIODO_FIN = ?');

            $stmt->bindParam(1, $tipo_asiento_id, PDO::PARAM_STR);
            $stmt->bindParam(2, $cod_empresa, PDO::PARAM_STR);
            $stmt->bindParam(3, $periodo_id, PDO::PARAM_STR);
            $stmt->bindParam(4, $cod_estado, PDO::PARAM_STR);
            $stmt->bindParam(5, $serie, PDO::PARAM_STR);
            $stmt->bindParam(6, $numero, PDO::PARAM_STR);
            $stmt->bindParam(7, $codigo_documento, PDO::PARAM_STR);
            $stmt->bindParam(8, $tipo_documento, PDO::PARAM_STR);
            $stmt->bindParam(9, $cuenta, PDO::PARAM_STR);
            $stmt->bindParam(10, $dia, PDO::PARAM_STR);
            $stmt->bindParam(11, $periodo_fin_id, PDO::PARAM_STR);
            $stmt->execute();

            $listaasiento = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
        //dd($listaasiento);

        return Datatables::of(collect($listaasiento))
            //->editColumn('FEC_ASIENTO', '{{date_format(date_create($FEC_ASIENTO), "d-m-Y")}}')
            //->setRowClass('dobleclickpc seleccionar')
            ->setRowClass(function ($item) {
                if ($item['IND_EXTORNO'] === '1') {
                    $class_row = 'dobleclickpcfijo seleccionar fila-desactivada';
                } else if ($item['IND_ANULADO'] === '1') {
                    $class_row = 'dobleclickpcfijo seleccionar fila-desactivada';
                } else {
                    $class_row = ' dobleclickpcfijo seleccionar';
                }
                return $class_row;
                //return 'dobleclickpc seleccionar fila-desactivada';
                //return $item->IND_EXTORNO . ' aqui';
            })
            ->setRowAttr([
                'style' => 'cursor: pointer;',
                'data_asiento_id' => '{{$COD_ASIENTO}}'
            ])
            ->make(true);

    }

    public function actionAjaxModalDetalleAsiento(Request $request)
    {

        $asiento_id = $request['asiento_id'];
        $idopcion = $request['idopcion'];
        $asiento = WEBAsiento::where('COD_ASIENTO', '=', $asiento_id)->first();
        $listaasientomovimiento = WEBAsientoMovimiento::where('COD_ASIENTO', '=', $asiento_id)
            //->where('COD_ESTADO','=',1)
            ->orderBy('NRO_LINEA', 'asc')->get();
        $funcion = $this;

        //dd($listaasientomovimiento);

        return View::make('registrodiario/modal/ajax/mdetalleasiento',
            [

                'asiento' => $asiento,
                'listaasientomovimiento' => $listaasientomovimiento,
                'ajax' => true,
            ]);
    }

    public function actionAjaxModalDetalleAsientoFijo(Request $request)
    {

        $asiento_id = $request['asiento_id'];
        $idopcion = $request['idopcion'];
        $asiento = WEBAsiento::where('COD_ASIENTO', '=', $asiento_id)->first();
        $listaasientomovimiento = WEBAsientoMovimiento::where('COD_ASIENTO', '=', $asiento_id)
            //->where('COD_ESTADO','=',1)
            ->orderBy('NRO_LINEA', 'asc')->get();
        $funcion = $this;


        return View::make('registrodiario/modal/ajax/detalleasiento',
            [

                'asiento' => $asiento,
                'listaasientomovimiento' => $listaasientomovimiento,
                'ajax' => true,
            ]);
    }


}
