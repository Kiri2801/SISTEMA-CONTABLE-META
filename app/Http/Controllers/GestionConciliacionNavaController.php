<?php

namespace App\Http\Controllers;

use Box\Spout\Common\Entity\Style\Border;
use Box\Spout\Common\Entity\Style\CellAlignment;
use Box\Spout\Common\Entity\Style\Color;
use Box\Spout\Writer\Common\Creator\Style\BorderBuilder;
use Box\Spout\Writer\Common\Creator\Style\StyleBuilder;
use Box\Spout\Writer\Common\Creator\WriterEntityFactory;
use Box\Spout\Reader\Common\Creator\ReaderEntityFactory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;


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


class GestionConciliacionNavaController extends Controller
{

    use GeneralesTraits;
    use AsientoModeloTraits;
    use PlanContableTraits;
    use ArchivoTraits;

    public function actionGestionOgg($idopcion)
    {

        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Ver');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/
        View::share('titulo', 'Conciliación Nava - PLE');
        $sel_tipo_asiento = 'LD';
        $sel_periodo = '';

        $anio = $this->anio;
        $array_anio_pc = $this->pc_array_anio_cuentas_contable(Session::get('empresas_meta')->COD_EMPR);
        $combo_anio_pc = $this->gn_generacion_combo_array('Seleccione año', '', $array_anio_pc);
        $combo_libro = ['LD' => 'LIBRO DIARIO'];
        $combo_periodo = $this->gn_combo_periodo_xanio_xempresa($anio, Session::get('empresas_meta')->COD_EMPR, '', 'Seleccione periodo');
        $funcion = $this;
        $combo_tran_gratuita = $this->gn_combo_transferencia_gratuita();
        $lista_asiento = array();

        return View::make('conciliacion.gestionlenava',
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

    public function actionAjaxBuscarListaPle(Request $request)
    {
        set_time_limit(0);
        ini_set("memory_limit", -1);
        ini_set('max_execution_time', 0);
        $tipo_asiento_id = $request['tipo_asiento_id'];
        $idopcion = $request['idopcion'];

        $funcion = $this;

        //compras
        if ($tipo_asiento_id == 'LC') {
            return View::make('conciliacion.ajax.alistaregistrodiariocompras',
                [
                    'idopcion' => $idopcion,
                    'funcion' => $funcion,
                    'ajax' => true,
                ]);
        }

        //ventas
        if ($tipo_asiento_id == 'LV') {
            return View::make('conciliacion.ajax.alistaregistrodiarioventas',
                [
                    'idopcion' => $idopcion,
                    'funcion' => $funcion,
                    'ajax' => true,
                ]);
        }

        //DIARIO
        if ($tipo_asiento_id == 'LD') {
            return View::make('conciliacion.ajax.alistadiario',
                [
                    'idopcion' => $idopcion,
                    'funcion' => $funcion,
                    'ajax' => true,
                ]);
        }

        if ($tipo_asiento_id == 'LM') {
            return View::make('conciliacion.ajax.alistamayor',
                [
                    'idopcion' => $idopcion,
                    'funcion' => $funcion,
                    'ajax' => true,
                ]);
        }

        if ($tipo_asiento_id == 'PC') {
            return View::make('conciliacion.ajax.alistaplancontable',
                [
                    'idopcion' => $idopcion,
                    'funcion' => $funcion,
                    'ajax' => true,
                ]);
        }
    }

    public function actionDescargarArchivoPle(Request $request)
    {
        set_time_limit(0);
        ini_set("memory_limit", -1);
        Log::info("Generando Conciliacion Nava - Parametros: ", $request->all());
        
        $data_archivo = $request['data_archivo']; // 'excel' o 'ple'
        if($data_archivo != 'excel'){
            $archivo_controller = new ArchivoController();
            return $archivo_controller->actionDescargarArchivoPle($request);
        }

        // --- INICIO CONCILIACION EXCEL ---
        $anio = $request['anio'];
        $periodo_id = $request['periodo_id'];
        $tipo_asiento_id = $request['tipo_asiento_id'];
        $cod_empresa = Session::get('empresas_meta')->COD_EMPR;

        // 1. Obtener Data de SIC (Sistema)
        // EXEC WEB.LISTAR_FORMATO_ASIENTOS_DIARIO_MAYOR @COD_PERIODO = '...', @COD_EMPRESA = '...', @IND_LIBRO = 'LD'
        $lista_sic = DB::connection('sqlsrv')->select('EXEC WEB.LISTAR_FORMATO_ASIENTOS_DIARIO_MAYOR 
                        @COD_PERIODO = ?, 
                        @COD_EMPRESA = ?, 
                        @IND_LIBRO = ?', 
                        [$periodo_id, $cod_empresa, $tipo_asiento_id]);

        // 2. Obtener Data de NAVA (Excel Subido)
        $lista_nava = DB::connection('sqlsrv')->table('WEB.CONCILIACION_NAVA')
            ->where('COD_EMPRESA', $cod_empresa)
            ->where('ANIO', $anio)
            ->where('PERIODO_ID', $periodo_id)
            ->where('TIPO_ASIENTO_ID', $tipo_asiento_id)
            ->get();

        // Categorias permitidas
        $cats_permitidas = ['COMPRAS', 'VENTAS', 'DIARIO'];

        // Estructuras para el cruce
        $sic_map = [];
        $nava_map = [];

        // Procesar SIC
        foreach($lista_sic as $item){
            $cat = trim(strtoupper($item->TXT_CATEGORIA_TIPO_ASIENTO));
            if(!in_array($cat, $cats_permitidas)) continue;

            // Formatear NROREF SIC: nro_serie_11 + "-" + correlativo(7)
            $serie = trim($item->nro_serie_11);
            $corr = trim($item->nro_correlativo_12);
            // Tomar los ultimos 7 digitos y rellenar a 7 si falta
            $corr_fmt = str_pad(substr($corr, -7), 7, '0', STR_PAD_LEFT);
            $nro_ref_sic = $serie . "-" . $corr_fmt;

            // Formatear RUC SIC: Si < 11 completar con DNI
            $ruc = trim($item->documento_cliente_09);
            if(strlen($ruc) < 11 && $ruc != ""){
                $ruc = "DNI" . $ruc;
            }

            $key = $cat . "|" . trim($item->cuenta_04) . "|" . $nro_ref_sic . "|" . $ruc;
            
            if(!isset($sic_map[$key])){
                $sic_map[$key] = [];
            }
            $sic_map[$key][] = $item;
        }

        // Procesar NAVA
        foreach($lista_nava as $item){
            $cat = trim(strtoupper($item->NOMORI));
            if(!in_array($cat, $cats_permitidas)) continue;

            $key = $cat . "|" . trim($item->CUENTA) . "|" . trim($item->NROREF) . "|" . trim($item->RUCREF);
            
            if(!isset($nava_map[$key])){
                $nava_map[$key] = [];
            }
            $nava_map[$key][] = $item;
        }

        // --- LOGICA DE CRUCE ---
        $conciliados = [];
        $diferencias = [];
        $solo_nava = [];
        $solo_sic = [];

        // Recorrer NAVA para encontrar matches y diferencias
        foreach($nava_map as $key => $items_nava){
            if(isset($sic_map[$key])){
                // Match de Llave
                $items_sic = $sic_map[$key];
                
                // Sumar totales por si hay varios movimientos
                $debe_nava = 0; $haber_nava = 0;
                foreach($items_nava as $n) { $debe_nava += $n->DEBE; $haber_nava += $n->HABER; }
                
                $debe_sic = 0; $haber_sic = 0;
                foreach($items_sic as $s) { $debe_sic += $s->debe_18; $haber_sic += $s->haber_19; }

                $row = [
                    'KEY' => $key,
                    'NAVA_DEBE' => $debe_nava, 'NAVA_HABER' => $haber_nava,
                    'SIC_DEBE' => $debe_sic, 'SIC_HABER' => $haber_sic,
                    'NAVA_ROWS' => $items_nava,
                    'SIC_ROWS' => $items_sic
                ];

                if(abs($debe_nava - $debe_sic) < 0.01 && abs($haber_nava - $haber_sic) < 0.01){
                    $conciliados[] = $row;
                } else {
                    $diferencias[] = $row;
                }
                // Quitar de SIC para saber que ya se proceso
                unset($sic_map[$key]);
            } else {
                // Solo en NAVA
                foreach($items_nava as $n) { $solo_nava[] = $n; }
            }
        }

        // Lo que quedo en SIC es "Solo en SIC"
        foreach($sic_map as $key => $items_sic){
            foreach($items_sic as $s) { $solo_sic[] = $s; }
        }


        try {
            // --- GENERAR EXCEL (DISEÑO PREMIUM POR CELDA) ---
            $nombre_archivo = "AUDITORIA_CONCILIACION_UNIFICADA_" . date('Ymd_His') . ".xlsx";
            $writer = WriterEntityFactory::createXLSXWriter();
            $writer->openToBrowser($nombre_archivo);

            // Estilos de Cabecera
            $head_nava = (new StyleBuilder())->setFontBold()->setFontSize(11)->setFontColor(Color::WHITE)->setBackgroundColor(Color::rgb(31, 128, 77))->setCellAlignment(CellAlignment::CENTER)->build();
            $head_sic  = (new StyleBuilder())->setFontBold()->setFontSize(11)->setFontColor(Color::WHITE)->setBackgroundColor(Color::rgb(33, 82, 115))->setCellAlignment(CellAlignment::CENTER)->build();
            $head_stat = (new StyleBuilder())->setFontBold()->setFontSize(11)->setFontColor(Color::WHITE)->setBackgroundColor(Color::BLACK)->setCellAlignment(CellAlignment::CENTER)->build();

            // Estilos de Celda por Estado (Fondo sutil)
            $bg_conciliado  = (new StyleBuilder())->setBackgroundColor(Color::rgb(232, 245, 233))->build(); // Verde muy claro
            $bg_diferencia  = (new StyleBuilder())->setBackgroundColor(Color::rgb(255, 248, 225))->build(); // Ambar muy claro
            $bg_error       = (new StyleBuilder())->setBackgroundColor(Color::rgb(255, 235, 238))->build(); // Rojo muy claro
            $style_money    = (new StyleBuilder())->setCellAlignment(CellAlignment::RIGHT)->build();

            // Construir Cabecera con estilos por celda
            $cells_head = [];
            $header_nava = ['NAVA_COMPRO','NAVA_FECHA','NAVA_GLOSA','NAVA_NRODOC','NAVA_NROREF','NAVA_CUENTA','NAVA_DESCRI','NAVA_NOMORI','NAVA_MES_AS','NAVA_CCOSTO','NAVA_CODSCC','NAVA_CODPOS','NAVA_DEBE','NAVA_HABER','NAVA_RUCREF','NAVA_MONEDA'];
            $header_sic  = ['SIC_PERIODO','SIC_CUENTA','SIC_MONEDA','SIC_RUC_DNI','SIC_TIPO_DOC','SIC_SERIE','SIC_CORRELATIVO','SIC_FECHA_VENC','SIC_GLOSA','SIC_DEBE','SIC_HABER','SIC_CATEGORIA'];
            
            foreach($header_nava as $h) { $cells_head[] = WriterEntityFactory::createCell($h, $head_nava); }
            foreach($header_sic as $h)  { $cells_head[] = WriterEntityFactory::createCell($h, $head_sic); }
            $cells_head[] = WriterEntityFactory::createCell('DIFERENCIA_DEBE', $head_stat);
            $cells_head[] = WriterEntityFactory::createCell('DIFERENCIA_HABER', $head_stat);
            $cells_head[] = WriterEntityFactory::createCell('ESTADO_FINAL', $head_stat);
            
            $writer->addRow(WriterEntityFactory::createRow($cells_head));

            $addPremiumRow = function($writer, $data, $base_style) {
                $cells = [];
                foreach($data as $val) {
                    $cells[] = WriterEntityFactory::createCell($val, $base_style);
                }
                $writer->addRow(WriterEntityFactory::createRow($cells));
            };

            // 1. CONCILIADOS Y DIFERENCIAS
            $all_matches = array_merge($conciliados, $diferencias);
            foreach($all_matches as $m){
                $n = $m['NAVA_ROWS'][0]; $s = $m['SIC_ROWS'][0];
                $is_ok = (abs($m['NAVA_DEBE'] - $m['SIC_DEBE']) < 0.01 && abs($m['NAVA_HABER'] - $m['SIC_HABER']) < 0.01);
                $estado = $is_ok ? 'CONCILIADO' : 'DIFERENCIA';
                $style = $is_ok ? $bg_conciliado : $bg_diferencia;

                $row_data = [
                    $n->COMPRO, $n->FECHA, $n->GLOSA, $n->NRODOC, $n->NROREF, $n->CUENTA, $n->DESCRI, $n->NOMORI, $n->MES_AS,
                    $n->CCOSTO, $n->CODSCC, $n->CODPOS, $m['NAVA_DEBE'], $m['NAVA_HABER'], $n->RUCREF, $n->MONEDA,
                    isset($s->periodo_01)?$s->periodo_01:'', isset($s->cuenta_04)?$s->cuenta_04:'', isset($s->moneda_07)?$s->moneda_07:'', 
                    isset($s->documento_cliente_09)?$s->documento_cliente_09:'', isset($s->tipo_documento_10)?$s->tipo_documento_10:'', 
                    isset($s->nro_serie_11)?$s->nro_serie_11:'', isset($s->nro_correlativo_12)?$s->nro_correlativo_12:'',
                    isset($s->fecha_vencimiento_14)?$s->fecha_vencimiento_14:'', isset($s->glosa_16)?$s->glosa_16:'', 
                    isset($s->debe_18)?$s->debe_18:0, isset($s->haber_19)?$s->haber_19:0, isset($s->TXT_CATEGORIA_TIPO_ASIENTO)?$s->TXT_CATEGORIA_TIPO_ASIENTO:'',
                    $m['NAVA_DEBE'] - $m['SIC_DEBE'], $m['NAVA_HABER'] - $m['SIC_HABER'],
                    $estado
                ];
                $addPremiumRow($writer, $row_data, $style);
            }

            // 2. SOLO EN NAVA
            foreach($solo_nava as $n){
                $row_data = [
                    $n->COMPRO, $n->FECHA, $n->GLOSA, $n->NRODOC, $n->NROREF, $n->CUENTA, $n->DESCRI, $n->NOMORI, $n->MES_AS,
                    $n->CCOSTO, $n->CODSCC, $n->CODPOS, $n->DEBE, $n->HABER, $n->RUCREF, $n->MONEDA,
                    '','','','','','','','','','','','',
                    $n->DEBE, $n->HABER,
                    'SOLO EN NAVA'
                ];
                $addPremiumRow($writer, $row_data, $bg_error);
            }

            // 3. SOLO EN SIC
            foreach($solo_sic as $s){
                $row_data = [
                    '','','','','','','','','','','','','','','','',
                    isset($s->periodo_01)?$s->periodo_01:'', isset($s->cuenta_04)?$s->cuenta_04:'', isset($s->moneda_07)?$s->moneda_07:'', 
                    isset($s->documento_cliente_09)?$s->documento_cliente_09:'', isset($s->tipo_documento_10)?$s->tipo_documento_10:'', 
                    isset($s->nro_serie_11)?$s->nro_serie_11:'', isset($s->nro_correlativo_12)?$s->nro_correlativo_12:'',
                    isset($s->fecha_vencimiento_14)?$s->fecha_vencimiento_14:'', isset($s->glosa_16)?$s->glosa_16:'', 
                    isset($s->debe_18)?$s->debe_18:0, isset($s->haber_19)?$s->haber_19:0, isset($s->TXT_CATEGORIA_TIPO_ASIENTO)?$s->TXT_CATEGORIA_TIPO_ASIENTO:'',
                    -(isset($s->debe_18)?$s->debe_18:0), -(isset($s->haber_19)?$s->haber_19:0),
                    'SOLO EN SIC'
                ];
                $addPremiumRow($writer, $row_data, $bg_error);
            }

            $writer->close();
            exit;
        } catch (\Exception $e) {
            dd("Error al generar Excel de Auditoria: " . $e->getMessage() . " en linea " . $e->getLine());
        }
    }

    public function actionAjaxBuscarListaPleData(Request $request)
    {
        $archivo_controller = new ArchivoController();
        return $archivo_controller->actionAjaxBuscarListaPleData($request);
    }

    private function asegurarTablaConciliacion()
    {
        $sql = "
        IF NOT EXISTS (SELECT * FROM sys.objects WHERE object_id = OBJECT_ID(N'[WEB].[CONCILIACION_NAVA]') AND type in (N'U'))
        BEGIN
            CREATE TABLE [WEB].[CONCILIACION_NAVA](
                [ID] [varchar](50) NOT NULL,
                [COD_EMPRESA] [varchar](50) NOT NULL,
                [ANIO] [int] NOT NULL,
                [PERIODO_ID] [varchar](50) NOT NULL,
                [TIPO_ASIENTO_ID] [varchar](50) NOT NULL,
                [COMPRO] [varchar](100) NULL,
                [FECHA] [varchar](20) NULL,
                [GLOSA] [text] NULL,
                [CODDOC] [varchar](20) NULL,
                [NRODOC] [varchar](50) NULL,
                [CODREF] [varchar](20) NULL,
                [NROREF] [varchar](50) NULL,
                [CUENTA] [varchar](50) NULL,
                [DESCRI] [text] NULL,
                [ORIGEN] [varchar](50) NULL,
                [NOMORI] [varchar](200) NULL,
                [MES_AS] [varchar](20) NULL,
                [CCOSTO] [varchar](50) NULL,
                [CODSCC] [varchar](50) NULL,
                [CODPOS] [varchar](50) NULL,
                [DEBE] [decimal](18, 2) NULL,
                [HABER] [decimal](18, 2) NULL,
                [CODSNT] [varchar](50) NULL,
                [IDCOMPRO] [varchar](100) NULL,
                [CODSUB] [varchar](50) NULL,
                [IDREFE] [varchar](100) NULL,
                [NOMREF] [varchar](200) NULL,
                [RUCREF] [varchar](20) NULL,
                [MONEDA] [varchar](10) NULL,
                [TIPCAM] [decimal](18, 4) NULL,
                [FECHAO] [varchar](20) NULL,
                [TXT_EMPRESA] [varchar](200) NULL,
                [TXT_PERIODO] [varchar](100) NULL,
                [TXT_TIPO_ASIENTO] [varchar](100) NULL,
                [FECHA_CREA] [datetime] NULL,
                [USUARIO_CREA] [varchar](50) NULL,
                CONSTRAINT [PK_CONCILIACION_NAVA] PRIMARY KEY CLUSTERED ([ID] ASC)
            )
        END";

        DB::connection('sqlsrv')->statement($sql);

        // Si la tabla ya existe, nos aseguramos que tenga las columnas nuevas
        $cols = [
            'TXT_EMPRESA' => "ALTER TABLE [WEB].[CONCILIACION_NAVA] ADD [TXT_EMPRESA] [varchar](200) NULL",
            'TXT_PERIODO' => "ALTER TABLE [WEB].[CONCILIACION_NAVA] ADD [TXT_PERIODO] [varchar](100) NULL",
            'TXT_TIPO_ASIENTO' => "ALTER TABLE [WEB].[CONCILIACION_NAVA] ADD [TXT_TIPO_ASIENTO] [varchar](100) NULL"
        ];

        foreach($cols as $col => $alterSql) {
            $checkSql = "IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[WEB].[CONCILIACION_NAVA]') AND name = '$col') BEGIN $alterSql END";
            DB::connection('sqlsrv')->statement($checkSql);
        }
    }

    public function actionAjaxImportarExcel(Request $request)
    {
        Log::info('Iniciando importacion - AjaxImportarExcel corregido');
        set_time_limit(0);
        ini_set("memory_limit", -1);
        ini_set('max_execution_time', 0);

        try {
            $this->asegurarTablaConciliacion();
        } catch (\Exception $e) {
            Log::error("Error al asegurar tabla: " . $e->getMessage());
        }

        $idopcion = $request['idopcion'];
        $archivo = $request->file('excel_nava');
        $path = $archivo->getRealPath();
        $extension = $archivo->getClientOriginalExtension();
        
        $anio = $request['anio'];
        $periodo_id = $request['periodo_id'];
        $tipo_asiento_id = $request['tipo_asiento_id'];
        $cod_empresa = Session::get('empresas_meta')->COD_EMPR;
        $txt_empresa = Session::get('empresas_meta')->NOM_EMPR;

        $periodo_obj = CONPeriodo::where('COD_PERIODO', $periodo_id)->first();
        $txt_periodo = $periodo_obj ? $periodo_obj->TXT_NOMBRE : '';

        $tipo_asiento_txt = '';
        if ($tipo_asiento_id == 'LC') $tipo_asiento_txt = 'REGISTRO DE COMPRAS';
        if ($tipo_asiento_id == 'LV') $tipo_asiento_txt = 'REGISTRO DE VENTAS';
        if ($tipo_asiento_id == 'LD') $tipo_asiento_txt = 'LIBRO DIARIO';
        if ($tipo_asiento_id == 'LM') $tipo_asiento_txt = 'LIBRO MAYOR';
        if ($tipo_asiento_id == 'PC') $tipo_asiento_txt = 'PLAN CONTABLE';
        
        // Intentar obtener el nombre del usuario de forma segura
        $usuario_obj = Session::get('usuario_meta');
        $usuario_registra = isset($usuario_obj->name) ? $usuario_obj->name : (isset($usuario_obj->nombre) ? $usuario_obj->nombre : $usuario_obj->id);

        // Limpiar data previa
        DB::connection('sqlsrv')->table('WEB.CONCILIACION_NAVA')
            ->where('COD_EMPRESA', $cod_empresa)
            ->where('ANIO', $anio)
            ->where('PERIODO_ID', $periodo_id)
            ->where('TIPO_ASIENTO_ID', $tipo_asiento_id)
            ->delete();

        // Generación de ID base
        $prefijo = $this->funciones->prefijomaestra();
        $id_base_full = $this->funciones->getCreateIdMaestra('WEB.CONCILIACION_NAVA');
        $correlativo = (int)substr($id_base_full, strlen($prefijo));

        $batch_data = array();
        $total_filas = 0;

        try {
            if ($extension == 'xlsx') {
                $reader = ReaderEntityFactory::createXLSXReader();
            } else if ($extension == 'csv') {
                $reader = ReaderEntityFactory::createCSVReader();
            } else {
                $reader = ReaderEntityFactory::createReaderFromFile($path);
            }

            $reader->open($path);
            $header_found = false;
            
            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $row) {
                    $cells = $row->getCells();
                    $rowData = [];
                    foreach ($cells as $cell) {
                        $rowData[] = $cell->getValue();
                    }
                    
                    if (!$header_found) {
                        if (isset($rowData[0]) && trim(strtoupper($rowData[0])) == 'COMPRO') {
                            $header_found = true;
                            continue;
                        }
                    } else {
                        if (isset($rowData[0]) && trim($rowData[0]) != '') {
                            
                            $fecha = isset($rowData[1]) ? $rowData[1] : '';
                            if($fecha instanceof \DateTime){ $fecha = $fecha->format('d/m/Y'); }
                            $fechao = isset($rowData[25]) ? $rowData[25] : '';
                            if($fechao instanceof \DateTime){ $fechao = $fechao->format('d/m/Y'); }

                            $current_id = $prefijo . str_pad($correlativo, 8, "0", STR_PAD_LEFT);
                            $correlativo++;

                            $batch_data[] = [
                                'ID'                => $current_id,
                                'COD_EMPRESA'       => $cod_empresa,
                                'ANIO'              => $anio,
                                'PERIODO_ID'        => $periodo_id,
                                'TIPO_ASIENTO_ID'   => $tipo_asiento_id,
                                'COMPRO'            => (string)(isset($rowData[0]) ? $rowData[0] : ''),
                                'FECHA'             => (string)$fecha,
                                'GLOSA'             => (string)(isset($rowData[2]) ? $rowData[2] : ''),
                                'CODDOC'            => (string)(isset($rowData[3]) ? $rowData[3] : ''),
                                'NRODOC'            => (string)(isset($rowData[4]) ? $rowData[4] : ''),
                                'CODREF'            => (string)(isset($rowData[5]) ? $rowData[5] : ''),
                                'NROREF'            => (string)(isset($rowData[6]) ? $rowData[6] : ''),
                                'CUENTA'            => (string)(isset($rowData[7]) ? $rowData[7] : ''),
                                'DESCRI'            => (string)(isset($rowData[8]) ? $rowData[8] : ''),
                                'ORIGEN'            => (string)(isset($rowData[9]) ? $rowData[9] : ''),
                                'NOMORI'            => (string)(isset($rowData[10]) ? $rowData[10] : ''),
                                'MES_AS'            => (string)(isset($rowData[11]) ? $rowData[11] : ''),
                                'CCOSTO'            => (string)(isset($rowData[12]) ? $rowData[12] : ''),
                                'CODSCC'            => (string)(isset($rowData[13]) ? $rowData[13] : ''),
                                'CODPOS'            => (string)(isset($rowData[14]) ? $rowData[14] : ''),
                                'DEBE'              => (float)(isset($rowData[15]) ? $rowData[15] : 0),
                                'HABER'             => (float)(isset($rowData[16]) ? $rowData[16] : 0),
                                'CODSNT'            => (string)(isset($rowData[17]) ? $rowData[17] : ''),
                                'IDCOMPRO'          => (string)(isset($rowData[18]) ? $rowData[18] : ''),
                                'CODSUB'            => (string)(isset($rowData[19]) ? $rowData[19] : ''),
                                'IDREFE'            => (string)(isset($rowData[20]) ? $rowData[20] : ''),
                                'NOMREF'            => (string)(isset($rowData[21]) ? $rowData[21] : ''),
                                'RUCREF'            => (string)(isset($rowData[22]) ? $rowData[22] : ''),
                                'MONEDA'            => (string)(isset($rowData[23]) ? $rowData[23] : ''),
                                'TIPCAM'            => (float)(isset($rowData[24]) ? $rowData[24] : 0),
                                'FECHAO'            => (string)$fechao,
                                'TXT_EMPRESA'       => (string)$txt_empresa,
                                'TXT_PERIODO'       => (string)$txt_periodo,
                                'TXT_TIPO_ASIENTO'  => (string)$tipo_asiento_txt,
                                'FECHA_CREA'        => date('Y-m-d H:i:s'),
                                'USUARIO_CREA'      => (string)$usuario_registra,
                            ];

                            $total_filas++;

                            // Insertamos en lotes de 50 para no superar el límite de 2100 parámetros de SQL Server
                            // 50 filas * 33 columnas = 1650 parámetros (OK)
                            if (count($batch_data) >= 50) {
                                DB::connection('sqlsrv')->table('WEB.CONCILIACION_NAVA')->insert($batch_data);
                                $batch_data = array();
                            }
                        }
                    }
                }
                break; 
            }
            if (count($batch_data) > 0) {
                DB::connection('sqlsrv')->table('WEB.CONCILIACION_NAVA')->insert($batch_data);
            }
            $reader->close();
        } catch (\Exception $e) {
            Log::error("Error en importacion a DB: " . $e->getMessage());
            return response()->json(['error' => 'Error al guardar en base de datos: ' . $e->getMessage()], 500);
        }

        return response()->json([
            'mensaje' => "Se cargaron con éxito " . $total_filas . " registros para el periodo seleccionado.",
            'total' => $total_filas,
            'success' => true
        ]);
    }

    public function actionAjaxVerificarCargaExistente(Request $request)
    {
        $anio = $request['anio'];
        $periodo_id = $request['periodo_id'];
        $tipo_asiento_id = $request['tipo_asiento_id'];
        $cod_empresa = Session::get('empresas_meta')->COD_EMPR;

        $registro = DB::connection('sqlsrv')->table('WEB.CONCILIACION_NAVA')
            ->where('COD_EMPRESA', $cod_empresa)
            ->where('ANIO', $anio)
            ->where('PERIODO_ID', $periodo_id)
            ->where('TIPO_ASIENTO_ID', $tipo_asiento_id)
            ->select('FECHA_CREA', 'USUARIO_CREA', DB::raw('count(*) as total'))
            ->groupBy('FECHA_CREA', 'USUARIO_CREA')
            ->first();

        

        if ($registro) {
            $fecha_formateada = date('d/m/Y H:i', strtotime($registro->FECHA_CREA));
            return response()->json([
                'existe' => true,
                'mensaje' => "Carga el " . $fecha_formateada,
                'total' => $registro->total
            ]);
        }

        // --- DIAGNOSTICO: Si no hay exacto, ¿hay algo para esta empresa? ---
        $total_empresa = DB::connection('sqlsrv')->table('WEB.CONCILIACION_NAVA')
            ->where('COD_EMPRESA', $cod_empresa)
            ->count();

        return response()->json([
            'existe' => false, 
            'total_empresa' => $total_empresa,
            'filtros' => "Emp: $cod_empresa, Anio: $anio, Per: $periodo_id, Lib: $tipo_asiento_id"
        ]);
    }

}
