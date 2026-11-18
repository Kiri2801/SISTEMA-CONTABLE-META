<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;

use Box\Spout\Common\Entity\Style\Border;
use Box\Spout\Common\Entity\Style\CellAlignment;
use Box\Spout\Common\Entity\Style\Color;
use Box\Spout\Writer\Common\Creator\Style\BorderBuilder;
use Box\Spout\Writer\Common\Creator\Style\StyleBuilder;
use Box\Spout\Writer\Common\Creator\WriterEntityFactory;

use App\Modelos\WEBAsiento;
use App\Modelos\WEBAsientoMovimiento;
use App\Modelos\CONPeriodo;

use App\Traits\GeneralesTraits;
use App\Traits\AsientoModeloTraits;
use App\Traits\PlanContableTraits;

use Yajra\Datatables\Datatables;
use Hashids;
use PDO;

class LibrosContablesController extends Controller
{
    use GeneralesTraits;
    use AsientoModeloTraits;
    use PlanContableTraits;

    /**
     * Vista principal del Reporte de Libros Contables
     */
    public function actionListarLibrosContables($idopcion = '8E5')
    {
        if (empty($idopcion)) {
            $idopcion = '8E5';
        }

        /******************* Validar Permisos URL **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Ver');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /***************************************************************/

        View::share('titulo', 'Libros Contables');

        $cod_empresa = Session::get('empresas_meta')->COD_EMPR;
        $anio_defecto = date('Y');
        $mes_defecto = date('m');

        // Combo de años contables
        $array_anio_pc = $this->pc_array_anio_cuentas_contable($cod_empresa);
        $combo_anio_pc = $this->gn_generacion_combo_array('Seleccione año', '', $array_anio_pc);

        // Combo de periodos para el año actual
        $combo_periodo = $this->gn_combo_periodo_xanio_xempresa($anio_defecto, $cod_empresa, '', 'TODOS LOS PERIODOS');

        // Periodo por defecto
        $array_periodo_pc = $this->gn_periodo_actual_xanio_xempresa($anio_defecto, $mes_defecto, $cod_empresa);
        $periodo_defecto = $array_periodo_pc ? $array_periodo_pc->COD_PERIODO : '';

        // Combo de Tipo de Asiento / Libros
        $combo_tipo_asiento = $this->gn_generacion_combo_categoria_tipo('TIPO_ASIENTO', 'TODOS LOS LIBROS', 'TODO');

        // Combo tipo de documento Sunat
        $tiposDoc = DB::table('STD.TIPO_DOCUMENTO')
            ->where('COD_ESTADO', 1)
            ->orderByRaw("CASE WHEN TXT_CODIGO IS NOT NULL AND TXT_CODIGO <> '' AND TXT_CODIGO <> '00' THEN 0 ELSE 1 END")
            ->orderBy('TXT_CODIGO', 'asc')
            ->orderBy('TXT_TIPO_DOCUMENTO', 'asc')
            ->get();

        $combo_tipo_documento = ['' => 'TODOS LOS COMPROBANTES'];
        foreach ($tiposDoc as $td) {
            $codSunat = trim($td->TXT_CODIGO);
            $nomSunat = trim($td->TXT_TIPO_DOCUMENTO);
            $label = ($codSunat ? '[' . $codSunat . '] ' : '') . $nomSunat;
            $combo_tipo_documento[$td->COD_TIPO_DOCUMENTO] = $label;
        }

        $funcion = $this;

        return View::make('libroscontables.listalibroscontables', [
            'idopcion'             => $idopcion,
            'combo_anio_pc'        => $combo_anio_pc,
            'combo_periodo'        => $combo_periodo,
            'combo_tipo_asiento'   => $combo_tipo_asiento,
            'combo_tipo_documento' => $combo_tipo_documento,
            'defecto_anio'         => $anio_defecto,
            'defecto_periodo'      => $periodo_defecto,
            'funcion'              => $funcion,
        ]);
    }

    /**
     * Búsqueda AJAX de asientos contables (Lista Superior)
     */
    public function actionAjaxBuscarAsientos(Request $request)
    {
        set_time_limit(0);
        ini_set("memory_limit", -1);

        $cod_empresa        = Session::get('empresas_meta')->COD_EMPR;
        $anio               = $request->input('anio', date('Y'));
        $periodo_id         = $request->input('periodo_id', '');
        $tipo_asiento_id    = $request->input('tipo_asiento_id', '');
        $dia                = $request->input('dia', '');
        $tipo_documento     = $request->input('tipo_documento', '');
        $numero_comprobante = trim($request->input('numero_comprobante', ''));
        $codigo_documento   = trim($request->input('codigo_documento', ''));
        $cuenta             = trim($request->input('cuenta', ''));
        $codigo_asiento     = trim($request->input('codigo_asiento', ''));

        $query = DB::table('WEB.asientos as AST')
            ->where('AST.COD_EMPR', $cod_empresa)
            ->where('AST.COD_ESTADO', 1);

        // Filtro por Asiento específico
        if (!empty($codigo_asiento)) {
            $query->where('AST.COD_ASIENTO', $codigo_asiento);
        } else {
            // Si el usuario busca un comprobante específico (ej: E001-0000000001 con serie o correlativo largo),
            // buscamos en todo el año para no restringirlo por el periodo por defecto.
            $esComprobanteEspecifico = (!empty($numero_comprobante) && (strpos($numero_comprobante, '-') !== false || strlen($numero_comprobante) >= 6));

            // Filtro por Periodo Contable o Año
            if (!$esComprobanteEspecifico && !empty($periodo_id) && $periodo_id !== 'TODO') {
                $query->where('AST.COD_PERIODO', $periodo_id);
            } elseif (!empty($anio)) {
                $periodos = DB::table('CON.PERIODO')
                    ->where('COD_EMPR', $cod_empresa)
                    ->where('COD_ANIO', $anio)
                    ->pluck('COD_PERIODO')
                    ->toArray();
                if (!empty($periodos)) {
                    $query->whereIn('AST.COD_PERIODO', $periodos);
                }
            }

            // Filtro por Libro / Tipo de Asiento
            if (!empty($tipo_asiento_id) && $tipo_asiento_id !== 'TODO') {
                $query->where('AST.COD_CATEGORIA_TIPO_ASIENTO', $tipo_asiento_id);
            }

            // Filtro por Día
            if (!empty($dia) && (int)$dia > 0) {
                $query->whereRaw('DAY(AST.FEC_ASIENTO) = ?', [(int)$dia]);
            }

            // Filtro por Tipo de Comprobante
            if (!empty($tipo_documento)) {
                $query->where(function ($q) use ($tipo_documento) {
                    $q->where('AST.TXT_CATEGORIA_TIPO_DOCUMENTO', 'like', '%' . $tipo_documento . '%')
                      ->orWhere('AST.COD_CATEGORIA_TIPO_DOCUMENTO', $tipo_documento);
                });
            }

            // Filtro por Serie / Número de Comprobante
            if (!empty($numero_comprobante)) {
                if (strpos($numero_comprobante, '-') !== false) {
                    list($serie, $numero) = explode('-', $numero_comprobante, 2);
                    $query->where('AST.NRO_SERIE', 'like', '%' . trim($serie) . '%')
                          ->where('AST.NRO_DOC', 'like', '%' . trim($numero) . '%');
                } else {
                    $query->where(function ($q) use ($numero_comprobante) {
                        $q->where('AST.NRO_DOC', 'like', '%' . $numero_comprobante . '%')
                          ->orWhere('AST.NRO_SERIE', 'like', '%' . $numero_comprobante . '%')
                          ->orWhere('AST.NRO_ASIENTO', 'like', '%' . $numero_comprobante . '%');
                    });
                }
            }

            // Filtro por Código de Documento / Referencia
            if (!empty($codigo_documento)) {
                $query->where('AST.TXT_REFERENCIA', 'like', '%' . $codigo_documento . '%');
            }

            // Filtro por Cuenta Contable (verifica existencia en los movimientos)
            if (!empty($cuenta)) {
                $query->whereExists(function ($q) use ($cuenta) {
                    $q->select(DB::raw(1))
                      ->from('WEB.asientomovimientos as MOV')
                      ->whereRaw('MOV.COD_ASIENTO = AST.COD_ASIENTO')
                      ->where('MOV.TXT_CUENTA_CONTABLE', 'like', $cuenta . '%');
                });
            }
        }

        $listaasiento = $query->leftJoin('STD.EMPRESA as EMP', 'EMP.COD_EMPR', '=', 'AST.COD_EMPR_CLI')
            ->select(
                'AST.COD_ASIENTO',
                'AST.COD_CATEGORIA_TIPO_ASIENTO',
                'AST.TXT_CATEGORIA_TIPO_ASIENTO',
                'AST.FEC_ASIENTO',
                'AST.NRO_ASIENTO',
                'AST.COD_CATEGORIA_TIPO_DOCUMENTO',
                'AST.TXT_CATEGORIA_TIPO_DOCUMENTO',
                'AST.NRO_SERIE',
                'AST.NRO_DOC',
                'EMP.NRO_DOCUMENTO as RUC_CLI',
                'AST.TXT_EMPR_CLI',
                'AST.NRO_SERIE_REF',
                'AST.NRO_DOC_REF',
                'AST.TXT_CATEGORIA_TIPO_DOCUMENTO_REF',
                'AST.TXT_REFERENCIA',
                'AST.CAN_TOTAL_DEBE',
                'AST.CAN_TOTAL_HABER',
                'AST.IND_ANULADO',
                'AST.IND_EXTORNO',
                'AST.TXT_GLOSA',
                DB::raw("CASE WHEN (
                    AST.COD_CATEGORIA_TIPO_ASIENTO IN ('TAS0000000000001', 'TAS0000000000002') 
                    OR UPPER(ISNULL(AST.TXT_CATEGORIA_TIPO_ASIENTO, '')) LIKE '%CAJA%' 
                    OR UPPER(ISNULL(AST.TXT_CATEGORIA_TIPO_ASIENTO, '')) LIKE '%BANCO%'
                ) AND EXISTS (
                    SELECT 1 
                    FROM WEB.asientomovimientos MOV 
                    INNER JOIN WEB.asientos AST_REF ON AST_REF.TXT_REFERENCIA = MOV.DOCUMENTO_REF AND AST_REF.COD_ESTADO = 1
                    WHERE MOV.COD_ASIENTO = AST.COD_ASIENTO 
                      AND MOV.COD_ESTADO = 1 
                      AND ISNULL(MOV.DOCUMENTO_REF, '') <> ''
                ) THEN 1 ELSE 0 END as IND_TIENE_REF_CLICKABLE"),
                DB::raw("CASE WHEN (
                    AST.COD_CATEGORIA_TIPO_ASIENTO IN ('TAS0000000000001', 'TAS0000000000002') 
                    OR UPPER(ISNULL(AST.TXT_CATEGORIA_TIPO_ASIENTO, '')) LIKE '%CAJA%' 
                    OR UPPER(ISNULL(AST.TXT_CATEGORIA_TIPO_ASIENTO, '')) LIKE '%BANCO%'
                ) AND EXISTS (
                    SELECT 1 
                    FROM WEB.asientomovimientos MOV 
                    WHERE MOV.COD_ASIENTO = AST.COD_ASIENTO 
                      AND MOV.COD_ESTADO = 1 
                      AND ISNULL(MOV.DOCUMENTO_REF, '') <> ''
                ) THEN 1 ELSE 0 END as IND_TIENE_DOC_REF")
            )
            ->orderBy('AST.FEC_ASIENTO', 'asc')
            ->orderBy('AST.COD_ASIENTO', 'asc')
            ->get();

        $data = [];
        foreach ($listaasiento as $item) {
            $tipo = trim($item->TXT_CATEGORIA_TIPO_DOCUMENTO);
            $serie = trim($item->NRO_SERIE);
            $doc = trim($item->NRO_DOC);
            $abrevTipo = !empty($tipo) ? substr($tipo, 0, 3) . '. ' : '';
            $serieDoc = (!empty($serie) || !empty($doc)) ? ($serie . ($serie && $doc ? '-' : '') . $doc) : '';
            $docTxt = !empty($serieDoc)
                ? ($abrevTipo ? $abrevTipo . ' /  ' . $serieDoc : $serieDoc)
                : '-';

            $txtRef = trim($item->TXT_REFERENCIA);

            $sRef = trim($item->NRO_SERIE_REF);
            $dRef = trim($item->NRO_DOC_REF);
            $tipoRef = trim($item->TXT_CATEGORIA_TIPO_DOCUMENTO_REF);
            $abrevTipoRef = !empty($tipoRef) ? substr($tipoRef, 0, 3) . '. ' : '';
            $serieDocRef = (!empty($sRef) || !empty($dRef)) ? ($sRef . ($sRef && $dRef ? '-' : '') . $dRef) : '';
            $ncndRef = !empty($serieDocRef)
                ? ($abrevTipoRef ? $abrevTipoRef . ' /  ' . $serieDocRef : $serieDocRef)
                : (!empty($tipoRef) ? $tipoRef : '-');

            $data[] = [
                'COD_ASIENTO'                  => $item->COD_ASIENTO,
                'AUX'                          => trim($item->TXT_CATEGORIA_TIPO_ASIENTO) ?: '-',
                'FEC_ASIENTO'                  => $item->FEC_ASIENTO ? date('d/m/Y', strtotime($item->FEC_ASIENTO)) : '-',
                'COMPRO'                       => $item->COD_ASIENTO,
                'TXT_CATEGORIA_TIPO_DOCUMENTO' => trim($item->TXT_CATEGORIA_TIPO_DOCUMENTO) ?: '-',
                'DOCUMENTO_TXT'                => $docTxt,
                'RUC_CLI'        => trim($item->RUC_CLI) ?: '-',
                'TXT_EMPR_CLI'   => trim($item->TXT_EMPR_CLI) ?: '-',
                'TXT_GLOSA'      => trim($item->TXT_GLOSA) ?: '-',
                'TXT_REFERENCIA' => $txtRef ?: '-',
                'NCND_REF_TXT'                 => $ncndRef,
                'IND_ANULADO'                  => $item->IND_ANULADO,
                'IND_EXTORNO'                  => $item->IND_EXTORNO,
                'IND_TIENE_REF_CLICKABLE'      => (int)$item->IND_TIENE_REF_CLICKABLE,
                'IND_TIENE_DOC_REF'            => (int)$item->IND_TIENE_DOC_REF,
                'DT_RowAttr'                   => [
                    'data-asiento-id' => $item->COD_ASIENTO,
                    'style'           => 'cursor: pointer;'
                ],
                'DT_RowClass'                  => (($item->IND_EXTORNO == 1 || $item->IND_ANULADO == 1) ? 'fila-asiento fila-desactivada' : 'fila-asiento')
                                                . ($item->IND_TIENE_REF_CLICKABLE == 1 ? ' fila-con-enlace-ref' : '')
            ];
        }

        return Response::json(['data' => $data]);
    }

    /**
     * Cargar Detalle de Movimientos / Cuentas de un Asiento (Lista Inferior)
     */
    public function actionAjaxDetalleAsiento(Request $request)
    {
        $asiento_id = $request->input('asiento_id');

        $asiento = DB::table('WEB.asientos as AST')
            ->leftJoin('CON.PERIODO as PER', 'PER.COD_PERIODO', '=', 'AST.COD_PERIODO')
            ->leftJoin('STD.EMPRESA as EMP', 'EMP.COD_EMPR', '=', 'AST.COD_EMPR_CLI')
            ->where('AST.COD_ASIENTO', $asiento_id)
            ->select(
                'AST.*',
                'PER.TXT_NOMBRE as NOM_PERIODO',
                'PER.TXT_CODIGO as COD_PERIODO_TXT',
                'EMP.NOM_EMPR as NOM_EMPR_CLI',
                'EMP.NRO_DOCUMENTO as RUC_CLI'
            )
            ->first();

        if (!$asiento) {
            return '<div class="alert alert-warning text-center" style="margin: 15px;">No se encontró información del asiento seleccionado.</div>';
        }

        $movimientos = DB::table('WEB.asientomovimientos as MOV')
            ->leftJoin('WEB.cuentacontables as CTA', 'CTA.id', '=', 'MOV.COD_CUENTA_CONTABLE')
            ->leftJoin('STD.EMPRESA as EMP_REF', 'EMP_REF.COD_EMPR', '=', 'MOV.COD_EMPR_CLI_REF')
            ->where('MOV.COD_ASIENTO', $asiento_id)
            ->where('MOV.COD_ESTADO', 1)
            ->orderByRaw("
                CASE WHEN MOV.IND_PRODUCTO = 2 THEN 1 ELSE 0 END ASC,
                CASE WHEN ISNULL(MOV.CAN_DEBE_MN, 0) > 0 OR ISNULL(MOV.CAN_DEBE_ME, 0) > 0 THEN 0 ELSE 1 END ASC,
                MOV.NRO_LINEA ASC,
                MOV.COD_ASIENTO_MOVIMIENTO ASC
            ")
            ->select(
                'MOV.*',
                'CTA.cuenta_contable_transferencia_debe as C_COSTO',
                'CTA.cuenta_contable_transferencia_debe02 as SUB_CC',
                'EMP_REF.NOM_EMPR as NOM_REF',
                'EMP_REF.NRO_DOCUMENTO as RUC_REF'
            )
            ->get();

        $total_debe_mn  = $movimientos->sum('CAN_DEBE_MN');
        $total_haber_mn = $movimientos->sum('CAN_HABER_MN');
        $total_debe_me  = $movimientos->sum('CAN_DEBE_ME');
        $total_haber_me = $movimientos->sum('CAN_HABER_ME');

        $codTipo = trim($asiento->COD_CATEGORIA_TIPO_ASIENTO);
        $txtTipo = strtoupper(trim($asiento->TXT_CATEGORIA_TIPO_ASIENTO));
        $esCajaBanco = in_array($codTipo, ['TAS0000000000001', 'TAS0000000000002'])
                    || stripos($txtTipo, 'CAJA') !== false
                    || stripos($txtTipo, 'BANCO') !== false;

        // Buscar coincidencias donde DOCUMENTO_REF de los movimientos coincide con TXT_REFERENCIA de WEB.asientos (COD_ESTADO = 1)
        // Únicamente para asientos de Caja y Bancos
        $asientosReferenciados = [];
        if ($esCajaBanco) {
            $documentosRef = $movimientos->pluck('DOCUMENTO_REF')
                ->map(function ($item) { return trim($item); })
                ->filter(function ($item) { return !empty($item); })
                ->unique()
                ->values()
                ->toArray();

            if (!empty($documentosRef)) {
                $asientosRef = DB::table('WEB.asientos as AST')
                    ->whereIn('AST.TXT_REFERENCIA', $documentosRef)
                    ->where('AST.COD_ESTADO', 1)
                    ->select(
                        'AST.COD_ASIENTO',
                        'AST.NRO_ASIENTO',
                        'AST.TXT_CATEGORIA_TIPO_ASIENTO',
                        'AST.TXT_CATEGORIA_TIPO_DOCUMENTO',
                        'AST.NRO_SERIE',
                        'AST.NRO_DOC',
                        'AST.TXT_REFERENCIA',
                        'AST.TXT_GLOSA',
                        'AST.FEC_ASIENTO'
                    )
                    ->get();

                foreach ($asientosRef as $ar) {
                    $keyRef = trim($ar->TXT_REFERENCIA);
                    $asientosReferenciados[$keyRef] = $ar;
                }
            }
        }

        return View::make('libroscontables.ajax.adetalleasiento', [
            'asiento'               => $asiento,
            'movimientos'           => $movimientos,
            'total_debe_mn'         => $total_debe_mn,
            'total_haber_mn'        => $total_haber_mn,
            'total_debe_me'         => $total_debe_me,
            'total_haber_me'        => $total_haber_me,
            'esCajaBanco'           => $esCajaBanco,
            'asientosReferenciados' => $asientosReferenciados,
        ]);
    }

    /**
     * Cargar un Asiento Referenciado específico para la tabla superior
     */
    public function actionAjaxCargarAsientoReferenciado(Request $request)
    {
        $cod_asiento = $request->input('cod_asiento');

        if (empty($cod_asiento)) {
            return Response::json(['success' => false, 'mensaje' => 'Código de asiento no proporcionado.']);
        }

        $item = DB::table('WEB.asientos as AST')
            ->leftJoin('STD.EMPRESA as EMP', 'EMP.COD_EMPR', '=', 'AST.COD_EMPR_CLI')
            ->where('AST.COD_ASIENTO', $cod_asiento)
            ->where('AST.COD_ESTADO', 1)
            ->select(
                'AST.*',
                'EMP.NRO_DOCUMENTO as RUC_CLI',
                DB::raw("CASE WHEN EXISTS (
                    SELECT 1 
                    FROM WEB.asientomovimientos MOV 
                    INNER JOIN WEB.asientos AST_REF ON AST_REF.TXT_REFERENCIA = MOV.DOCUMENTO_REF AND AST_REF.COD_ESTADO = 1
                    WHERE MOV.COD_ASIENTO = AST.COD_ASIENTO 
                      AND MOV.COD_ESTADO = 1 
                      AND ISNULL(MOV.DOCUMENTO_REF, '') <> ''
                ) THEN 1 ELSE 0 END as IND_TIENE_REF_CLICKABLE"),
                DB::raw("CASE WHEN (
                    AST.COD_CATEGORIA_TIPO_ASIENTO IN ('TAS0000000000001', 'TAS0000000000002') 
                    OR UPPER(ISNULL(AST.TXT_CATEGORIA_TIPO_ASIENTO, '')) LIKE '%CAJA%' 
                    OR UPPER(ISNULL(AST.TXT_CATEGORIA_TIPO_ASIENTO, '')) LIKE '%BANCO%'
                ) AND EXISTS (
                    SELECT 1 
                    FROM WEB.asientomovimientos MOV 
                    WHERE MOV.COD_ASIENTO = AST.COD_ASIENTO 
                      AND MOV.COD_ESTADO = 1 
                      AND ISNULL(MOV.DOCUMENTO_REF, '') <> ''
                ) THEN 1 ELSE 0 END as IND_TIENE_DOC_REF")
            )
            ->first();

        if (!$item) {
            return Response::json(['success' => false, 'mensaje' => 'No se encontró el asiento contable referenciado.']);
        }

        $tipo = trim($item->TXT_CATEGORIA_TIPO_DOCUMENTO);
        $serie = trim($item->NRO_SERIE);
        $doc = trim($item->NRO_DOC);
        $abrevTipo = !empty($tipo) ? substr($tipo, 0, 3) . '. ' : '';
        $serieDoc = (!empty($serie) || !empty($doc)) ? ($serie . ($serie && $doc ? '-' : '') . $doc) : '';
        $docTxt = !empty($serieDoc)
            ? ($abrevTipo ? $abrevTipo . ' /  ' . $serieDoc : $serieDoc)
            : '-';

        $txtRef = trim($item->TXT_REFERENCIA);

        $sRef = trim($item->NRO_SERIE_REF);
        $dRef = trim($item->NRO_DOC_REF);
        $tipoRef = trim($item->TXT_CATEGORIA_TIPO_DOCUMENTO_REF);
        $abrevTipoRef = !empty($tipoRef) ? substr($tipoRef, 0, 3) . '. ' : '';
        $serieDocRef = (!empty($sRef) || !empty($dRef)) ? ($sRef . ($sRef && $dRef ? '-' : '') . $dRef) : '';
        $ncndRef = !empty($serieDocRef)
            ? ($abrevTipoRef ? $abrevTipoRef . ' /  ' . $serieDocRef : $serieDocRef)
            : (!empty($tipoRef) ? $tipoRef : '-');

        $row = [
            'COD_ASIENTO'                  => $item->COD_ASIENTO,
            'AUX'                          => trim($item->TXT_CATEGORIA_TIPO_ASIENTO) ?: '-',
            'FEC_ASIENTO'                  => $item->FEC_ASIENTO ? date('d/m/Y', strtotime($item->FEC_ASIENTO)) : '-',
            'COMPRO'                       => $item->COD_ASIENTO,
            'TXT_CATEGORIA_TIPO_DOCUMENTO' => trim($item->TXT_CATEGORIA_TIPO_DOCUMENTO) ?: '-',
            'DOCUMENTO_TXT'                => $docTxt,
            'RUC_CLI'        => trim($item->RUC_CLI) ?: '-',
            'TXT_EMPR_CLI'   => trim($item->TXT_EMPR_CLI) ?: '-',
            'TXT_GLOSA'      => trim($item->TXT_GLOSA) ?: '-',
            'TXT_REFERENCIA' => $txtRef ?: '-',
            'NCND_REF_TXT'                 => $ncndRef,
            'IND_ANULADO'                  => $item->IND_ANULADO,
            'IND_EXTORNO'                  => $item->IND_EXTORNO,
            'IND_TIENE_REF_CLICKABLE'      => (int)$item->IND_TIENE_REF_CLICKABLE,
            'IND_TIENE_DOC_REF'            => (int)$item->IND_TIENE_DOC_REF,
            'DT_RowAttr'                   => [
                'data-asiento-id' => $item->COD_ASIENTO,
                'style'           => 'cursor: pointer;'
            ],
            'DT_RowClass'                  => (($item->IND_EXTORNO == 1 || $item->IND_ANULADO == 1) ? 'fila-asiento fila-desactivada' : 'fila-asiento')
                                            . ($item->IND_TIENE_REF_CLICKABLE == 1 ? ' fila-con-enlace-ref' : '')
        ];

        return Response::json([
            'success'    => true,
            'asiento_id' => $item->COD_ASIENTO,
            'row'        => $row,
            'info'       => [
                'tipo'      => trim($item->TXT_CATEGORIA_TIPO_ASIENTO),
                'nro'       => trim($item->COD_ASIENTO),
                'documento' => $docTxt !== '-' ? $docTxt : trim($item->TXT_REFERENCIA),
                'glosa'     => trim($item->TXT_GLOSA)
            ]
        ]);
    }

    /**
     * Descarga del Reporte de Libros Contables en Excel
     */
    public function actionDescargarExcel(Request $request)
    {
        set_time_limit(0);
        ini_set("memory_limit", -1);

        $cod_empresa        = Session::get('empresas_meta')->COD_EMPR;
        $nom_empresa        = Session::get('empresas_meta')->NOM_EMPR;
        $anio               = $request->input('anio', date('Y'));
        $periodo_id         = $request->input('periodo_id', '');
        $tipo_asiento_id    = $request->input('tipo_asiento_id', '');
        $dia                = $request->input('dia', '');
        $tipo_documento     = $request->input('tipo_documento', '');
        $numero_comprobante = trim($request->input('numero_comprobante', ''));
        $codigo_documento   = trim($request->input('codigo_documento', ''));
        $cuenta             = trim($request->input('cuenta', ''));
        $codigo_asiento     = trim($request->input('codigo_asiento', ''));

        $query = DB::table('WEB.asientos as AST')
            ->where('AST.COD_EMPR', $cod_empresa)
            ->where('AST.COD_ESTADO', 1);

        if (!empty($codigo_asiento)) {
            $query->where('AST.COD_ASIENTO', $codigo_asiento);
        } else {
            $esComprobanteEspecifico = (!empty($numero_comprobante) && (strpos($numero_comprobante, '-') !== false || strlen($numero_comprobante) >= 6));

            if (!$esComprobanteEspecifico && !empty($periodo_id) && $periodo_id !== 'TODO') {
                $query->where('AST.COD_PERIODO', $periodo_id);
            } elseif (!empty($anio)) {
                $periodos = DB::table('CON.PERIODO')
                    ->where('COD_EMPR', $cod_empresa)
                    ->where('COD_ANIO', $anio)
                    ->pluck('COD_PERIODO')
                    ->toArray();
                if (!empty($periodos)) {
                    $query->whereIn('AST.COD_PERIODO', $periodos);
                }
            }

            if (!empty($tipo_asiento_id) && $tipo_asiento_id !== 'TODO') {
                $query->where('AST.COD_CATEGORIA_TIPO_ASIENTO', $tipo_asiento_id);
            }

            if (!empty($dia) && (int)$dia > 0) {
                $query->whereRaw('DAY(AST.FEC_ASIENTO) = ?', [(int)$dia]);
            }

            if (!empty($tipo_documento)) {
                $query->where(function ($q) use ($tipo_documento) {
                    $q->where('AST.TXT_CATEGORIA_TIPO_DOCUMENTO', 'like', '%' . $tipo_documento . '%')
                      ->orWhere('AST.COD_CATEGORIA_TIPO_DOCUMENTO', $tipo_documento);
                });
            }

            if (!empty($numero_comprobante)) {
                if (strpos($numero_comprobante, '-') !== false) {
                    list($serie, $numero) = explode('-', $numero_comprobante, 2);
                    $query->where('AST.NRO_SERIE', 'like', '%' . trim($serie) . '%')
                          ->where('AST.NRO_DOC', 'like', '%' . trim($numero) . '%');
                } else {
                    $query->where(function ($q) use ($numero_comprobante) {
                        $q->where('AST.NRO_DOC', 'like', '%' . $numero_comprobante . '%')
                          ->orWhere('AST.NRO_SERIE', 'like', '%' . $numero_comprobante . '%')
                          ->orWhere('AST.NRO_ASIENTO', 'like', '%' . $numero_comprobante . '%');
                    });
                }
            }

            if (!empty($codigo_documento)) {
                $query->where('AST.TXT_REFERENCIA', 'like', '%' . $codigo_documento . '%');
            }

            if (!empty($cuenta)) {
                $query->whereExists(function ($q) use ($cuenta) {
                    $q->select(DB::raw(1))
                      ->from('WEB.asientomovimientos as MOV')
                      ->whereRaw('MOV.COD_ASIENTO = AST.COD_ASIENTO')
                      ->where('MOV.TXT_CUENTA_CONTABLE', 'like', $cuenta . '%');
                });
            }
        }

        $asientos = $query->leftJoin('STD.EMPRESA as EMP', 'EMP.COD_EMPR', '=', 'AST.COD_EMPR_CLI')
            ->select(
                'AST.COD_ASIENTO',
                'AST.TXT_CATEGORIA_TIPO_ASIENTO',
                'AST.FEC_ASIENTO',
                'AST.NRO_ASIENTO',
                'AST.TXT_CATEGORIA_TIPO_DOCUMENTO',
                'AST.NRO_SERIE',
                'AST.NRO_DOC',
                'EMP.NRO_DOCUMENTO as RUC_CLI',
                'AST.TXT_EMPR_CLI',
                'AST.NRO_SERIE_REF',
                'AST.NRO_DOC_REF',
                'AST.TXT_CATEGORIA_TIPO_DOCUMENTO_REF',
                'AST.TXT_REFERENCIA',
                'AST.CAN_TOTAL_DEBE',
                'AST.CAN_TOTAL_HABER',
                'AST.TXT_GLOSA'
            )
            ->orderBy('AST.FEC_ASIENTO', 'asc')
            ->orderBy('AST.COD_ASIENTO', 'asc')
            ->get();

        $codAsientos = $asientos->pluck('COD_ASIENTO')->toArray();

        // Cargar movimientos agrupados
        $movimientos = [];
        if (!empty($codAsientos)) {
            $movs = DB::table('WEB.asientomovimientos as MOV')
                ->leftJoin('WEB.cuentacontables as CTA', 'CTA.id', '=', 'MOV.COD_CUENTA_CONTABLE')
                ->leftJoin('STD.EMPRESA as EMP_REF', 'EMP_REF.COD_EMPR', '=', 'MOV.COD_EMPR_CLI_REF')
                ->whereIn('MOV.COD_ASIENTO', $codAsientos)
                ->where('MOV.COD_ESTADO', 1)
                ->orderByRaw("
                    CASE WHEN MOV.IND_PRODUCTO = 2 THEN 1 ELSE 0 END ASC,
                    CASE WHEN ISNULL(MOV.CAN_DEBE_MN, 0) > 0 OR ISNULL(MOV.CAN_DEBE_ME, 0) > 0 THEN 0 ELSE 1 END ASC,
                    MOV.NRO_LINEA ASC,
                    MOV.COD_ASIENTO_MOVIMIENTO ASC
                ")
                ->select(
                    'MOV.*',
                    'CTA.cuenta_contable_transferencia_debe as C_COSTO',
                    'CTA.cuenta_contable_transferencia_debe02 as SUB_CC',
                    'EMP_REF.NOM_EMPR as NOM_REF',
                    'EMP_REF.NRO_DOCUMENTO as RUC_REF'
                )
                ->get();

            foreach ($movs as $m) {
                $movimientos[$m->COD_ASIENTO][] = $m;
            }
        }

        // Generar archivo Excel con Spout
        $fileName = 'Libros_Contables_' . date('Ymd_His') . '.xlsx';
        $exportDir = storage_path('diario/exportar');
        if (!file_exists($exportDir)) {
            mkdir($exportDir, 0777, true);
        }
        $filePath = $exportDir . '/' . $fileName;

        $writer = WriterEntityFactory::createXLSXWriter();
        $writer->openToFile($filePath);

        // Estilos
        $border = (new BorderBuilder())
            ->setBorderRight(Color::BLACK, Border::WIDTH_THIN, Border::STYLE_SOLID)
            ->setBorderLeft(Color::BLACK, Border::WIDTH_THIN, Border::STYLE_SOLID)
            ->setBorderTop(Color::BLACK, Border::WIDTH_THIN, Border::STYLE_SOLID)
            ->setBorderBottom(Color::BLACK, Border::WIDTH_THIN, Border::STYLE_SOLID)
            ->build();

        $styleTitle = (new StyleBuilder())
            ->setFontName('Calibri')
            ->setFontBold()
            ->setFontSize(14)
            ->setFontColor(Color::DARK_BLUE)
            ->build();

        $styleHeader = (new StyleBuilder())
            ->setFontName('Calibri')
            ->setFontBold()
            ->setFontSize(9)
            ->setFontColor(Color::WHITE)
            ->setBackgroundColor(Color::rgb(29, 58, 109))
            ->setCellAlignment(CellAlignment::CENTER)
            ->setBorder($border)
            ->build();

        $styleAsientoHeader = (new StyleBuilder())
            ->setFontName('Calibri')
            ->setFontBold()
            ->setFontSize(9)
            ->setFontColor(Color::BLACK)
            ->setBackgroundColor(Color::rgb(220, 230, 242))
            ->setBorder($border)
            ->build();

        $styleData = (new StyleBuilder())
            ->setFontName('Calibri')
            ->setFontSize(9)
            ->setFontColor(Color::BLACK)
            ->setBorder($border)
            ->build();

        $styleNumber = (new StyleBuilder())
            ->setFontName('Calibri')
            ->setFontSize(9)
            ->setFontColor(Color::BLACK)
            ->setCellAlignment(CellAlignment::RIGHT)
            ->setBorder($border)
            ->build();

        $styleTotal = (new StyleBuilder())
            ->setFontName('Calibri')
            ->setFontBold()
            ->setFontSize(9)
            ->setFontColor(Color::BLACK)
            ->setBackgroundColor(Color::rgb(255, 242, 204))
            ->setCellAlignment(CellAlignment::RIGHT)
            ->setBorder($border)
            ->build();

        // Título del reporte
        $writer->addRow(WriterEntityFactory::createRow([
            WriterEntityFactory::createCell($nom_empresa, $styleTitle)
        ]));
        $writer->addRow(WriterEntityFactory::createRow([
            WriterEntityFactory::createCell('REPORTE DETALLADO DE LIBROS CONTABLES', $styleTitle)
        ]));
        $writer->addRow(WriterEntityFactory::createRow([
            WriterEntityFactory::createCell('Fecha de Emisión: ' . date('d/m/Y H:i:s'))
        ]));
        $writer->addRow(WriterEntityFactory::createRow([])); // Fila vacía

        // Encabezados de columnas
        $headers = [
            WriterEntityFactory::createCell('ASIENTO', $styleHeader),
            WriterEntityFactory::createCell('FECHA', $styleHeader),
            WriterEntityFactory::createCell('TIPO ASIENTO', $styleHeader),
            WriterEntityFactory::createCell('TIPO DOCUMENTO', $styleHeader),
            WriterEntityFactory::createCell('DOCUMENTO', $styleHeader),
            WriterEntityFactory::createCell('R.U.C.', $styleHeader),
            WriterEntityFactory::createCell('RAZÓN SOCIAL / TERCERO', $styleHeader),
            WriterEntityFactory::createCell('CUENTA', $styleHeader),
            WriterEntityFactory::createCell('GLOSA / DESCRIPCIÓN', $styleHeader),
            WriterEntityFactory::createCell('D/H', $styleHeader),
            WriterEntityFactory::createCell('DEBE S/', $styleHeader),
            WriterEntityFactory::createCell('HABER S/', $styleHeader),
            WriterEntityFactory::createCell('DEBE US$', $styleHeader),
            WriterEntityFactory::createCell('HABER US$', $styleHeader),
            WriterEntityFactory::createCell('C. COSTO', $styleHeader),
            WriterEntityFactory::createCell('SUB CC', $styleHeader),
            WriterEntityFactory::createCell('N° REFERENCIA', $styleHeader),
            WriterEntityFactory::createCell('DOC. REF. (NC/ND)', $styleHeader),
            WriterEntityFactory::createCell('DOC. REF. MOVIMIENTO', $styleHeader),
        ];
        $writer->addRow(WriterEntityFactory::createRow($headers));

        $granTotalDebeMn  = 0;
        $granTotalHaberMn = 0;
        $granTotalDebeMe  = 0;
        $granTotalHaberMe = 0;

        foreach ($asientos as $ast) {
            $fecStr = $ast->FEC_ASIENTO ? date('d/m/Y', strtotime($ast->FEC_ASIENTO)) : '';
            $tipoDoc = trim($ast->TXT_CATEGORIA_TIPO_DOCUMENTO);
            $sDoc = trim($ast->NRO_SERIE);
            $nDoc = trim($ast->NRO_DOC);
            $abrevTipo = !empty($tipoDoc) ? substr($tipoDoc, 0, 3) . '. ' : '';
            $serieDoc = (!empty($sDoc) || !empty($nDoc)) ? ($sDoc . ($sDoc && $nDoc ? '-' : '') . $nDoc) : '';
            $docStr = !empty($serieDoc)
                ? ($abrevTipo ? $abrevTipo . ' /  ' . $serieDoc : $serieDoc)
                : '-';

            $txtRef = trim($ast->TXT_REFERENCIA);

            $sRef = trim($ast->NRO_SERIE_REF);
            $dRef = trim($ast->NRO_DOC_REF);
            $tipoRef = trim($ast->TXT_CATEGORIA_TIPO_DOCUMENTO_REF);
            $abrevTipoRef = !empty($tipoRef) ? substr($tipoRef, 0, 3) . '. ' : '';
            $serieDocRef = (!empty($sRef) || !empty($dRef)) ? ($sRef . ($sRef && $dRef ? '-' : '') . $dRef) : '';
            $ncndRef = !empty($serieDocRef)
                ? ($abrevTipoRef ? $abrevTipoRef . ' /  ' . $serieDocRef : $serieDocRef)
                : (!empty($tipoRef) ? $tipoRef : '-');

            $movsAsiento = isset($movimientos[$ast->COD_ASIENTO]) ? $movimientos[$ast->COD_ASIENTO] : [];

            if (empty($movsAsiento)) {
                // Si no tiene movimientos detallados, mostrar solo la fila de cabecera
                $cells = [
                    WriterEntityFactory::createCell($ast->COD_ASIENTO, $styleData),
                    WriterEntityFactory::createCell($fecStr, $styleData),
                    WriterEntityFactory::createCell(trim($ast->TXT_CATEGORIA_TIPO_ASIENTO), $styleData),
                    WriterEntityFactory::createCell(trim($ast->TXT_CATEGORIA_TIPO_DOCUMENTO) ?: '-', $styleData),
                    WriterEntityFactory::createCell($docStr, $styleData),
                    WriterEntityFactory::createCell(trim($ast->RUC_CLI) ?: '-', $styleData),
                    WriterEntityFactory::createCell(trim($ast->TXT_EMPR_CLI) ?: '-', $styleData),
                    WriterEntityFactory::createCell('-', $styleData),
                    WriterEntityFactory::createCell(trim($ast->TXT_GLOSA) ?: '-', $styleData),
                    WriterEntityFactory::createCell('-', $styleData),
                    WriterEntityFactory::createCell(number_format((float)$ast->CAN_TOTAL_DEBE, 2, '.', ''), $styleNumber),
                    WriterEntityFactory::createCell(number_format((float)$ast->CAN_TOTAL_HABER, 2, '.', ''), $styleNumber),
                    WriterEntityFactory::createCell('0.00', $styleNumber),
                    WriterEntityFactory::createCell('0.00', $styleNumber),
                    WriterEntityFactory::createCell('-', $styleData),
                    WriterEntityFactory::createCell('-', $styleData),
                    WriterEntityFactory::createCell($txtRef ?: '-', $styleData),
                    WriterEntityFactory::createCell($ncndRef, $styleData),
                    WriterEntityFactory::createCell('-', $styleData),
                ];
                $writer->addRow(WriterEntityFactory::createRow($cells));
                $granTotalDebeMn  += (float)$ast->CAN_TOTAL_DEBE;
                $granTotalHaberMn += (float)$ast->CAN_TOTAL_HABER;
            } else {
                foreach ($movsAsiento as $mov) {
                    $debeMn  = (float)$mov->CAN_DEBE_MN;
                    $haberMn = (float)$mov->CAN_HABER_MN;
                    $debeMe  = (float)$mov->CAN_DEBE_ME;
                    $haberMe = (float)$mov->CAN_HABER_ME;

                    $granTotalDebeMn  += $debeMn;
                    $granTotalHaberMn += $haberMn;
                    $granTotalDebeMe  += $debeMe;
                    $granTotalHaberMe += $haberMe;

                    $dh = $debeMn > 0 ? 'D' : 'H';
                    $rucItem = trim($mov->RUC_REF) ?: (trim($ast->RUC_CLI) ?: '-');
                    $nomItem = trim($mov->NOM_REF) ?: (trim($ast->TXT_EMPR_CLI) ?: '-');
                    $refItem = trim($mov->DOCUMENTO_REF) ?: '-';

                    $cells = [
                        WriterEntityFactory::createCell($ast->COD_ASIENTO, $styleData),
                        WriterEntityFactory::createCell($fecStr, $styleData),
                        WriterEntityFactory::createCell(trim($ast->TXT_CATEGORIA_TIPO_ASIENTO), $styleData),
                        WriterEntityFactory::createCell(trim($ast->TXT_CATEGORIA_TIPO_DOCUMENTO) ?: '-', $styleData),
                        WriterEntityFactory::createCell($docStr, $styleData),
                        WriterEntityFactory::createCell($rucItem, $styleData),
                        WriterEntityFactory::createCell($nomItem, $styleData),
                        WriterEntityFactory::createCell($mov->TXT_CUENTA_CONTABLE, $styleData),
                        WriterEntityFactory::createCell($mov->TXT_GLOSA, $styleData),
                        WriterEntityFactory::createCell($dh, $styleData),
                        WriterEntityFactory::createCell(number_format($debeMn, 2, '.', ''), $styleNumber),
                        WriterEntityFactory::createCell(number_format($haberMn, 2, '.', ''), $styleNumber),
                        WriterEntityFactory::createCell(number_format($debeMe, 2, '.', ''), $styleNumber),
                        WriterEntityFactory::createCell(number_format($haberMe, 2, '.', ''), $styleNumber),
                        WriterEntityFactory::createCell($mov->C_COSTO ?: '-', $styleData),
                        WriterEntityFactory::createCell($mov->SUB_CC ?: '-', $styleData),
                        WriterEntityFactory::createCell($txtRef ?: '-', $styleData),
                        WriterEntityFactory::createCell($ncndRef, $styleData),
                        WriterEntityFactory::createCell($refItem, $styleData),
                    ];
                    $writer->addRow(WriterEntityFactory::createRow($cells));
                }
            }
        }

        // Fila de Totales Generales
        $totalCells = [
            WriterEntityFactory::createCell('TOTALES GENERALES', $styleTotal),
            WriterEntityFactory::createCell('', $styleTotal),
            WriterEntityFactory::createCell('', $styleTotal),
            WriterEntityFactory::createCell('', $styleTotal),
            WriterEntityFactory::createCell('', $styleTotal),
            WriterEntityFactory::createCell('', $styleTotal),
            WriterEntityFactory::createCell('', $styleTotal),
            WriterEntityFactory::createCell('', $styleTotal),
            WriterEntityFactory::createCell('', $styleTotal),
            WriterEntityFactory::createCell('', $styleTotal),
            WriterEntityFactory::createCell(number_format($granTotalDebeMn, 2, '.', ''), $styleTotal),
            WriterEntityFactory::createCell(number_format($granTotalHaberMn, 2, '.', ''), $styleTotal),
            WriterEntityFactory::createCell(number_format($granTotalDebeMe, 2, '.', ''), $styleTotal),
            WriterEntityFactory::createCell(number_format($granTotalHaberMe, 2, '.', ''), $styleTotal),
            WriterEntityFactory::createCell('', $styleTotal),
            WriterEntityFactory::createCell('', $styleTotal),
            WriterEntityFactory::createCell('', $styleTotal),
            WriterEntityFactory::createCell('', $styleTotal),
            WriterEntityFactory::createCell('', $styleTotal),
        ];
        $writer->addRow(WriterEntityFactory::createRow($totalCells));

        $writer->close();

        if (file_exists($filePath)) {
            return Response::download($filePath)->deleteFileAfterSend(true);
        }

        return Redirect::back()->with('errorbd', 'No se pudo generar el archivo Excel.');
    }

    /**
     * Descarga del Reporte de Detalle de un Asiento / Factura específica en Excel
     */
    public function actionDescargarDetalleExcel($asiento_id = null, Request $request = null)
    {
        set_time_limit(0);
        ini_set("memory_limit", -1);

        if (empty($asiento_id) && $request) {
            $asiento_id = $request->input('asiento_id');
        }

        if (empty($asiento_id)) {
            return Redirect::back()->with('errorbd', 'No se ha seleccionado ningún comprobante para exportar su detalle.');
        }

        $empresa = Session::get('empresas_meta');
        $cod_empresa = $empresa ? $empresa->COD_EMPR : '';
        $nom_empresa = $empresa ? $empresa->NOM_EMPR : 'EMPRESA';
        $ruc_empresa = $empresa ? $empresa->NRO_DOCUMENTO : '';

        // Cargar información de cabecera del asiento
        $asiento = DB::table('WEB.asientos as AST')
            ->leftJoin('CON.PERIODO as PER', 'PER.COD_PERIODO', '=', 'AST.COD_PERIODO')
            ->leftJoin('STD.EMPRESA as EMP', 'EMP.COD_EMPR', '=', 'AST.COD_EMPR_CLI')
            ->where('AST.COD_ASIENTO', $asiento_id)
            ->select(
                'AST.*',
                'PER.TXT_NOMBRE as NOM_PERIODO',
                'PER.TXT_CODIGO as COD_PERIODO_TXT',
                'EMP.NOM_EMPR as NOM_EMPR_CLI',
                'EMP.NRO_DOCUMENTO as RUC_CLI'
            )
            ->first();

        if (!$asiento) {
            return Redirect::back()->with('errorbd', 'No se encontró el comprobante contable solicitado.');
        }

        // Cargar movimientos ordenados según regla contable
        $movimientos = DB::table('WEB.asientomovimientos as MOV')
            ->leftJoin('WEB.cuentacontables as CTA', 'CTA.id', '=', 'MOV.COD_CUENTA_CONTABLE')
            ->leftJoin('STD.EMPRESA as EMP_REF', 'EMP_REF.COD_EMPR', '=', 'MOV.COD_EMPR_CLI_REF')
            ->where('MOV.COD_ASIENTO', $asiento_id)
            ->where('MOV.COD_ESTADO', 1)
            ->orderByRaw("
                CASE WHEN MOV.IND_PRODUCTO = 2 THEN 1 ELSE 0 END ASC,
                CASE WHEN ISNULL(MOV.CAN_DEBE_MN, 0) > 0 OR ISNULL(MOV.CAN_DEBE_ME, 0) > 0 THEN 0 ELSE 1 END ASC,
                MOV.NRO_LINEA ASC,
                MOV.COD_ASIENTO_MOVIMIENTO ASC
            ")
            ->select(
                'MOV.*',
                'CTA.cuenta_contable_transferencia_debe as C_COSTO',
                'CTA.cuenta_contable_transferencia_debe02 as SUB_CC',
                'EMP_REF.NOM_EMPR as NOM_REF',
                'EMP_REF.NRO_DOCUMENTO as RUC_REF'
            )
            ->get();

        // Directorio de exportación
        $cleanNro = preg_replace('/[^A-Za-z0-9_-]/', '', trim($asiento->NRO_ASIENTO ?: $asiento->COD_ASIENTO));
        $fileName = 'Detalle_' . $cleanNro . '_' . date('Ymd_His') . '.xlsx';
        $exportDir = storage_path('diario/exportar');
        if (!file_exists($exportDir)) {
            mkdir($exportDir, 0777, true);
        }
        $filePath = $exportDir . '/' . $fileName;

        $writer = WriterEntityFactory::createXLSXWriter();
        $writer->openToFile($filePath);

        // Estilos
        $border = (new BorderBuilder())
            ->setBorderRight(Color::BLACK, Border::WIDTH_THIN, Border::STYLE_SOLID)
            ->setBorderLeft(Color::BLACK, Border::WIDTH_THIN, Border::STYLE_SOLID)
            ->setBorderTop(Color::BLACK, Border::WIDTH_THIN, Border::STYLE_SOLID)
            ->setBorderBottom(Color::BLACK, Border::WIDTH_THIN, Border::STYLE_SOLID)
            ->build();

        $styleTitle = (new StyleBuilder())
            ->setFontName('Calibri')
            ->setFontBold()
            ->setFontSize(13)
            ->setFontColor(Color::DARK_BLUE)
            ->build();

        $styleMetaLabel = (new StyleBuilder())
            ->setFontName('Calibri')
            ->setFontBold()
            ->setFontSize(9)
            ->setFontColor(Color::BLACK)
            ->build();

        $styleMetaValue = (new StyleBuilder())
            ->setFontName('Calibri')
            ->setFontSize(9)
            ->setFontColor(Color::BLACK)
            ->build();

        $styleHeader = (new StyleBuilder())
            ->setFontName('Calibri')
            ->setFontBold()
            ->setFontSize(9)
            ->setFontColor(Color::WHITE)
            ->setBackgroundColor(Color::rgb(29, 58, 109))
            ->setCellAlignment(CellAlignment::CENTER)
            ->setBorder($border)
            ->build();

        $styleData = (new StyleBuilder())
            ->setFontName('Calibri')
            ->setFontSize(9)
            ->setFontColor(Color::BLACK)
            ->setBorder($border)
            ->build();

        $styleDataCenter = (new StyleBuilder())
            ->setFontName('Calibri')
            ->setFontSize(9)
            ->setFontColor(Color::BLACK)
            ->setCellAlignment(CellAlignment::CENTER)
            ->setBorder($border)
            ->build();

        $styleNumber = (new StyleBuilder())
            ->setFontName('Calibri')
            ->setFontSize(9)
            ->setFontColor(Color::BLACK)
            ->setCellAlignment(CellAlignment::RIGHT)
            ->setBorder($border)
            ->build();

        $styleTotal = (new StyleBuilder())
            ->setFontName('Calibri')
            ->setFontBold()
            ->setFontSize(9)
            ->setFontColor(Color::BLACK)
            ->setBackgroundColor(Color::rgb(255, 242, 204))
            ->setCellAlignment(CellAlignment::RIGHT)
            ->setBorder($border)
            ->build();

        // 1. Título y Empresa
        $writer->addRow(WriterEntityFactory::createRow([
            WriterEntityFactory::createCell($nom_empresa . ($ruc_empresa ? ' (' . $ruc_empresa . ')' : ''), $styleTitle)
        ]));
        $writer->addRow(WriterEntityFactory::createRow([
            WriterEntityFactory::createCell('DETALLE DE ASIENTO CONTABLE / COMPROBANTE', $styleTitle)
        ]));
        $writer->addRow(WriterEntityFactory::createRow([
            WriterEntityFactory::createCell('Fecha de Emisión del Reporte: ' . date('d/m/Y H:i:s'))
        ]));
        $writer->addRow(WriterEntityFactory::createRow([])); // Fila en blanco

        // 2. Metadatos del Comprobante
        $fecAsiento = $asiento->FEC_ASIENTO ? date('d/m/Y', strtotime($asiento->FEC_ASIENTO)) : '-';
        $docCompleto = (!empty($asiento->NRO_SERIE) || !empty($asiento->NRO_DOC))
            ? (trim($asiento->NRO_SERIE) . '-' . trim($asiento->NRO_DOC))
            : trim($asiento->TXT_REFERENCIA);
        $proveedor = trim($asiento->NOM_EMPR_CLI) ?: trim($asiento->TXT_EMPR_CLI);
        $rucProv = trim($asiento->RUC_CLI) ?: trim($asiento->COD_EMPR_CLI);

        $writer->addRow(WriterEntityFactory::createRow([
            WriterEntityFactory::createCell('Libro / Auxiliar:', $styleMetaLabel),
            WriterEntityFactory::createCell(trim($asiento->TXT_CATEGORIA_TIPO_ASIENTO), $styleMetaValue),
            WriterEntityFactory::createCell('N° Asiento / Compro:', $styleMetaLabel),
            WriterEntityFactory::createCell(trim($asiento->COD_ASIENTO), $styleMetaValue),
            WriterEntityFactory::createCell('Fecha Contable:', $styleMetaLabel),
            WriterEntityFactory::createCell($fecAsiento, $styleMetaValue),
        ]));

        $writer->addRow(WriterEntityFactory::createRow([
            WriterEntityFactory::createCell('Periodo:', $styleMetaLabel),
            WriterEntityFactory::createCell(trim($asiento->COD_PERIODO_TXT ?: $asiento->NOM_PERIODO), $styleMetaValue),
            WriterEntityFactory::createCell('Tipo Comprobante:', $styleMetaLabel),
            WriterEntityFactory::createCell(trim($asiento->TXT_CATEGORIA_TIPO_DOCUMENTO) ?: '-', $styleMetaValue),
            WriterEntityFactory::createCell('N° Comprobante:', $styleMetaLabel),
            WriterEntityFactory::createCell($docCompleto ?: '-', $styleMetaValue),
        ]));

        $writer->addRow(WriterEntityFactory::createRow([
            WriterEntityFactory::createCell('RUC / Documento:', $styleMetaLabel),
            WriterEntityFactory::createCell($rucProv ?: '-', $styleMetaValue),
            WriterEntityFactory::createCell('Razón Social / Tercero:', $styleMetaLabel),
            WriterEntityFactory::createCell($proveedor ?: '-', $styleMetaValue),
            WriterEntityFactory::createCell('Moneda / T.C.:', $styleMetaLabel),
            WriterEntityFactory::createCell(trim($asiento->TXT_CATEGORIA_MONEDA) . ' | T.C: ' . number_format((float)$asiento->CAN_TIPO_CAMBIO, 4), $styleMetaValue),
        ]));

        $writer->addRow(WriterEntityFactory::createRow([
            WriterEntityFactory::createCell('Glosa General:', $styleMetaLabel),
            WriterEntityFactory::createCell(trim($asiento->TXT_GLOSA), $styleMetaValue),
        ]));
        $writer->addRow(WriterEntityFactory::createRow([])); // Fila en blanco

        // 3. Encabezados de la Tabla Inferior
        $headers = [
            WriterEntityFactory::createCell('CUENTA', $styleHeader),
            WriterEntityFactory::createCell('GLOSA / DESCRIPCIÓN', $styleHeader),
            WriterEntityFactory::createCell('DS', $styleHeader),
            WriterEntityFactory::createCell('T_M', $styleHeader),
            WriterEntityFactory::createCell('DEBE S/', $styleHeader),
            WriterEntityFactory::createCell('HABER S/', $styleHeader),
            WriterEntityFactory::createCell('DOCUMENTO_REF', $styleHeader),
            WriterEntityFactory::createCell('C_COSTO', $styleHeader),
            WriterEntityFactory::createCell('SUB_CC', $styleHeader),
            WriterEntityFactory::createCell('DEBE US$', $styleHeader),
            WriterEntityFactory::createCell('HABER US$', $styleHeader),
            WriterEntityFactory::createCell('COD_EMPR_CLI_REF', $styleHeader),
            WriterEntityFactory::createCell('NOMBRE / RAZÓN SOCIAL', $styleHeader),
            WriterEntityFactory::createCell('RUC', $styleHeader),
        ];
        $writer->addRow(WriterEntityFactory::createRow($headers));

        // 4. Filas de Movimientos
        $totDebeMn = 0;
        $totHaberMn = 0;
        $totDebeMe = 0;
        $totHaberMe = 0;

        foreach ($movimientos as $mov) {
            $debeMn  = (float)$mov->CAN_DEBE_MN;
            $haberMn = (float)$mov->CAN_HABER_MN;
            $debeMe  = (float)$mov->CAN_DEBE_ME;
            $haberMe = (float)$mov->CAN_HABER_ME;

            $totDebeMn  += $debeMn;
            $totHaberMn += $haberMn;
            $totDebeMe  += $debeMe;
            $totHaberMe += $haberMe;

            $dh = $debeMn > 0 ? 'D' : ($haberMn > 0 ? 'H' : '-');
            $tm = $mov->IND_PRODUCTO == '2' ? '*' : '';
            $refMov = trim($mov->DOCUMENTO_REF) ?: '-';
            $nomMov = trim($mov->NOM_REF);
            $rucMov = trim($mov->RUC_REF);

            $cells = [
                WriterEntityFactory::createCell($mov->TXT_CUENTA_CONTABLE, $styleData),
                WriterEntityFactory::createCell($mov->TXT_GLOSA, $styleData),
                WriterEntityFactory::createCell($dh, $styleDataCenter),
                WriterEntityFactory::createCell($tm, $styleDataCenter),
                WriterEntityFactory::createCell(number_format($debeMn, 2, '.', ''), $styleNumber),
                WriterEntityFactory::createCell(number_format($haberMn, 2, '.', ''), $styleNumber),
                WriterEntityFactory::createCell($refMov, $styleData),
                WriterEntityFactory::createCell($mov->C_COSTO ?: '', $styleDataCenter),
                WriterEntityFactory::createCell($mov->SUB_CC ?: '', $styleDataCenter),
                WriterEntityFactory::createCell(number_format($debeMe, 2, '.', ''), $styleNumber),
                WriterEntityFactory::createCell(number_format($haberMe, 2, '.', ''), $styleNumber),
                WriterEntityFactory::createCell(trim($mov->COD_EMPR_CLI_REF) ?: '-', $styleDataCenter),
                WriterEntityFactory::createCell($nomMov, $styleData),
                WriterEntityFactory::createCell($rucMov, $styleData),
            ];
            $writer->addRow(WriterEntityFactory::createRow($cells));
        }

        // 5. Fila de Totales
        $cuadrado = abs($totDebeMn - $totHaberMn) < 0.01;
        $estadoCuadre = $cuadrado ? 'CUADRADO' : 'DESCUADRADO';

        $totalCells = [
            WriterEntityFactory::createCell('TOTALES:', $styleTotal),
            WriterEntityFactory::createCell($estadoCuadre, $styleTotal),
            WriterEntityFactory::createCell('', $styleTotal),
            WriterEntityFactory::createCell('', $styleTotal),
            WriterEntityFactory::createCell(number_format($totDebeMn, 2, '.', ''), $styleTotal),
            WriterEntityFactory::createCell(number_format($totHaberMn, 2, '.', ''), $styleTotal),
            WriterEntityFactory::createCell('', $styleTotal),
            WriterEntityFactory::createCell('', $styleTotal),
            WriterEntityFactory::createCell('', $styleTotal),
            WriterEntityFactory::createCell(number_format($totDebeMe, 2, '.', ''), $styleTotal),
            WriterEntityFactory::createCell(number_format($totHaberMe, 2, '.', ''), $styleTotal),
            WriterEntityFactory::createCell('', $styleTotal),
            WriterEntityFactory::createCell('', $styleTotal),
            WriterEntityFactory::createCell('', $styleTotal),
        ];
        $writer->addRow(WriterEntityFactory::createRow($totalCells));

        $writer->close();

        if (file_exists($filePath)) {
            return Response::download($filePath)->deleteFileAfterSend(true);
        }

        return Redirect::back()->with('errorbd', 'No se pudo generar el archivo Excel.');
    }
}
