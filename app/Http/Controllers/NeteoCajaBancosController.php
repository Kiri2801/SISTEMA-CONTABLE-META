<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;

use Box\Spout\Common\Entity\Style\Border;
use Box\Spout\Common\Entity\Style\CellAlignment;
use Box\Spout\Common\Entity\Style\Color;
use Box\Spout\Writer\Common\Creator\Style\BorderBuilder;
use Box\Spout\Writer\Common\Creator\Style\StyleBuilder;
use Box\Spout\Writer\Common\Creator\WriterEntityFactory;

use App\Traits\GeneralesTraits;
use App\Traits\AsientoModeloTraits;
use App\Traits\PlanContableTraits;

class NeteoCajaBancosController extends Controller
{
    use GeneralesTraits;
    use AsientoModeloTraits;
    use PlanContableTraits;

    /**
     * Vista principal del Reporte de Neteo Caja y Bancos vs Provisiones
     */
    public function actionListarNeteoCajaBancos($idopcion = 'xln')
    {
        if (empty($idopcion)) {
            $idopcion = 'xln';
        }

        /******************* Validar Permisos URL **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Ver');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /***************************************************************/

        View::share('titulo', 'Neteo de Caja y Bancos');

        $cod_empresa  = Session::get('empresas_meta')->COD_EMPR;
        $anio_defecto = date('Y');
        $mes_defecto  = date('m');

        // Combo de años contables
        $array_anio_pc = $this->pc_array_anio_cuentas_contable($cod_empresa);
        $combo_anio_pc = $this->gn_generacion_combo_array('Seleccione año', '', $array_anio_pc);

        // Combo de periodos para el año actual
        $combo_periodo = $this->gn_combo_periodo_xanio_xempresa($anio_defecto, $cod_empresa, '', 'TODOS LOS PERIODOS');

        // Periodo por defecto
        $array_periodo_pc = $this->gn_periodo_actual_xanio_xempresa($anio_defecto, $mes_defecto, $cod_empresa);
        $periodo_defecto = $array_periodo_pc ? $array_periodo_pc->COD_PERIODO : '';

        // Combo de Tipo de Asiento específico para Caja y Bancos
        $tiposAsientoCB = DB::table('CMP.CATEGORIA')
            ->where('COD_ESTADO', 1)
            ->where('TXT_GRUPO', 'TIPO_ASIENTO')
            ->where(function ($q) {
                $q->whereIn('COD_CATEGORIA', ['TAS0000000000001', 'TAS0000000000002'])
                  ->orWhere('NOM_CATEGORIA', 'like', '%CAJA%')
                  ->orWhere('NOM_CATEGORIA', 'like', '%BANCO%');
            })
            ->pluck('NOM_CATEGORIA', 'COD_CATEGORIA')
            ->toArray();

        $combo_tipo_asiento = ['TODO' => 'TODOS (CAJA Y BANCOS)'] + $tiposAsientoCB;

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

        return View::make('neteocajabancos.listaneteocajabancos', [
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
     * Construye la consulta base para el reporte de neteo consolidado
     */
    private function construirConsultaNeteo(Request $request, $cod_empresa)
    {
        $anio               = $request->input('anio', date('Y'));
        $periodo_id         = $request->input('periodo_id', '');
        $tipo_asiento_id    = $request->input('tipo_asiento_id', '');
        $dia                = $request->input('dia', '');
        $tipo_documento     = $request->input('tipo_documento', '');
        $numero_comprobante = trim($request->input('numero_comprobante', ''));
        $cuenta             = trim($request->input('cuenta', ''));
        $codigo_asiento     = trim($request->input('codigo_asiento', ''));
        $filtro_estado_neteo= trim($request->input('filtro_estado_neteo', ''));
        $incluir_historico  = $request->input('incluir_historico', '1'); // '1' = No cortar trazabilidad de pagos

        $query = DB::table('WEB.asientomovimientos as MOV_PAGO')
            ->join('WEB.asientos as AST_PAGO', 'AST_PAGO.COD_ASIENTO', '=', 'MOV_PAGO.COD_ASIENTO')
            ->leftJoin('STD.EMPRESA as EMP_PAGO', 'EMP_PAGO.COD_EMPR', '=', 'AST_PAGO.COD_EMPR_CLI')
            ->join('WEB.asientos as AST_PROV', function ($join) use ($cod_empresa) {
                $join->on('AST_PROV.TXT_REFERENCIA', '=', 'MOV_PAGO.DOCUMENTO_REF')
                     ->where('AST_PROV.COD_EMPR', '=', $cod_empresa)
                     ->where('AST_PROV.COD_ESTADO', '=', 1);
            })
            ->leftJoin('STD.EMPRESA as EMP_PROV', 'EMP_PROV.COD_EMPR', '=', 'AST_PROV.COD_EMPR_CLI')
            ->leftJoin('WEB.asientomovimientos as MOV_PROV', function ($join) {
                $join->on('MOV_PROV.COD_ASIENTO', '=', 'AST_PROV.COD_ASIENTO')
                     ->where('MOV_PROV.COD_ESTADO', '=', 1)
                     ->whereRaw("SUBSTRING(MOV_PROV.TXT_CUENTA_CONTABLE, 1, 2) IN ('12', '13', '14', '16', '17', '41', '42', '43', '44', '45', '46', '47')");
            })
            ->where('AST_PAGO.COD_EMPR', $cod_empresa)
            ->where('AST_PAGO.COD_ESTADO', 1)
            ->where('MOV_PAGO.COD_ESTADO', 1)
            ->whereIn('AST_PAGO.COD_CATEGORIA_TIPO_ASIENTO', ['TAS0000000000001', 'TAS0000000000002'])
            ->whereRaw("ISNULL(RTRIM(LTRIM(MOV_PAGO.DOCUMENTO_REF)), '') <> ''")
            ->whereRaw("ISNULL(RTRIM(LTRIM(AST_PROV.TXT_REFERENCIA)), '') <> ''");

        // Filtro por Asiento de Pago específico
        if (!empty($codigo_asiento)) {
            $query->where(function ($q) use ($codigo_asiento) {
                $q->where('AST_PAGO.COD_ASIENTO', $codigo_asiento)
                  ->orWhere('AST_PROV.COD_ASIENTO', $codigo_asiento);
            });
        } else {
            $esComprobanteEspecifico = (!empty($numero_comprobante) && (strpos($numero_comprobante, '-') !== false || strlen($numero_comprobante) >= 6));

            // Si es un comprobante específico o se seleccionó 'TODOS', no se restringe por periodo
            if (!$esComprobanteEspecifico && !empty($periodo_id) && $periodo_id !== 'TODO') {
                $query->where('AST_PAGO.COD_PERIODO', $periodo_id);
            } elseif (!empty($anio)) {
                $periodos = DB::table('CON.PERIODO')
                    ->where('COD_EMPR', $cod_empresa)
                    ->where('COD_ANIO', $anio)
                    ->pluck('COD_PERIODO')
                    ->toArray();
                if (!empty($periodos)) {
                    $query->whereIn('AST_PAGO.COD_PERIODO', $periodos);
                }
            }

            // Tipo de Asiento de Caja / Banco
            if (!empty($tipo_asiento_id) && $tipo_asiento_id !== 'TODO') {
                $query->where('AST_PAGO.COD_CATEGORIA_TIPO_ASIENTO', $tipo_asiento_id);
            }

            // Día del Pago
            if (!empty($dia) && (int)$dia > 0) {
                $query->whereRaw('DAY(AST_PAGO.FEC_ASIENTO) = ?', [(int)$dia]);
            }

            // Tipo Documento provisión
            if (!empty($tipo_documento)) {
                $query->where(function ($q) use ($tipo_documento) {
                    $q->where('AST_PROV.TXT_CATEGORIA_TIPO_DOCUMENTO', 'like', '%' . $tipo_documento . '%')
                      ->orWhere('AST_PROV.COD_CATEGORIA_TIPO_DOCUMENTO', $tipo_documento);
                });
            }

            // Serie / Número comprobante provisión
            if (!empty($numero_comprobante)) {
                if (strpos($numero_comprobante, '-') !== false) {
                    list($serie, $numero) = explode('-', $numero_comprobante, 2);
                    $query->where('AST_PROV.NRO_SERIE', 'like', '%' . trim($serie) . '%')
                          ->where('AST_PROV.NRO_DOC', 'like', '%' . trim($numero) . '%');
                } else {
                    $query->where(function ($q) use ($numero_comprobante) {
                        $q->where('AST_PROV.NRO_DOC', 'like', '%' . $numero_comprobante . '%')
                          ->orWhere('AST_PROV.NRO_SERIE', 'like', '%' . $numero_comprobante . '%')
                          ->orWhere('AST_PROV.NRO_ASIENTO', 'like', '%' . $numero_comprobante . '%');
                    });
                }
            }

            // Cuenta contable
            if (!empty($cuenta)) {
                $query->where(function ($q) use ($cuenta) {
                    $q->where('MOV_PAGO.TXT_CUENTA_CONTABLE', 'like', $cuenta . '%')
                      ->orWhere('MOV_PROV.TXT_CUENTA_CONTABLE', 'like', $cuenta . '%');
                });
            }

            // Filtro por Estado de Neteo
            if ($filtro_estado_neteo === 'COINCIDE') {
                $query->whereRaw("LTRIM(RTRIM(MOV_PAGO.TXT_CUENTA_CONTABLE)) = LTRIM(RTRIM(MOV_PROV.TXT_CUENTA_CONTABLE))");
            } elseif ($filtro_estado_neteo === 'DISCREPANCIA') {
                $query->whereRaw("LTRIM(RTRIM(MOV_PAGO.TXT_CUENTA_CONTABLE)) <> LTRIM(RTRIM(ISNULL(MOV_PROV.TXT_CUENTA_CONTABLE, '')))");
            }
        }

        return $query;
    }

    /**
     * Búsqueda AJAX de registros neteados en una sola fila
     */
    public function actionAjaxBuscarNeteo(Request $request)
    {
        set_time_limit(0);
        ini_set("memory_limit", -1);

        $cod_empresa = Session::get('empresas_meta')->COD_EMPR;
        $query = $this->construirConsultaNeteo($request, $cod_empresa);

        $registros = $query->select(
            // Datos del Pago (Caja / Bancos)
            'AST_PAGO.COD_ASIENTO as ASIENTO_PAGO',
            'AST_PAGO.FEC_ASIENTO as FEC_PAGO',
            'AST_PAGO.TXT_CATEGORIA_TIPO_ASIENTO as AUX_PAGO',
            'MOV_PAGO.TXT_CUENTA_CONTABLE as CTA_PAGO',
            'MOV_PAGO.CAN_DEBE_MN as DEBE_PAGO_MN',
            'MOV_PAGO.CAN_HABER_MN as HABER_PAGO_MN',
            'MOV_PAGO.DOCUMENTO_REF',
            'AST_PAGO.TXT_GLOSA as GLOSA_PAGO',
            'EMP_PAGO.NRO_DOCUMENTO as RUC_PAGO',
            'AST_PAGO.TXT_EMPR_CLI as EMPR_PAGO',
            // Datos de la Provisión Origen
            'AST_PROV.COD_ASIENTO as ASIENTO_PROV',
            'AST_PROV.FEC_ASIENTO as FEC_PROV',
            'AST_PROV.TXT_CATEGORIA_TIPO_ASIENTO as AUX_PROV',
            'AST_PROV.TXT_CATEGORIA_TIPO_DOCUMENTO as TIPO_DOC_PROV',
            'AST_PROV.NRO_SERIE as SERIE_PROV',
            'AST_PROV.NRO_DOC as DOC_PROV',
            'AST_PROV.TXT_REFERENCIA as REF_PROV',
            'AST_PROV.TXT_GLOSA as GLOSA_PROV',
            'EMP_PROV.NRO_DOCUMENTO as RUC_PROV',
            'AST_PROV.TXT_EMPR_CLI as EMPR_PROV',
            'MOV_PROV.TXT_CUENTA_CONTABLE as CTA_PROV',
            'MOV_PROV.CAN_DEBE_MN as DEBE_PROV_MN',
            'MOV_PROV.CAN_HABER_MN as HABER_PROV_MN'
        )
        ->orderBy('AST_PAGO.FEC_ASIENTO', 'asc')
        ->orderBy('AST_PAGO.COD_ASIENTO', 'asc')
        ->get();

        // Obtener el total acumulado y lista de pagos por Documento Referencial para auditoría expandible
        $docRefs = $registros->pluck('DOCUMENTO_REF')->filter()->unique()->values()->toArray();
        $acumuladosPagos = [];
        $listaDetallePagos = [];

        if (!empty($docRefs)) {
            $chunks = array_chunk($docRefs, 1500);
            foreach ($chunks as $chunk) {
                // Pagos detallados para el desglose expandible
                $pagosDetalle = DB::table('WEB.asientomovimientos as MOV')
                    ->join('WEB.asientos as AST', 'AST.COD_ASIENTO', '=', 'MOV.COD_ASIENTO')
                    ->whereIn('MOV.DOCUMENTO_REF', $chunk)
                    ->where('AST.COD_EMPR', $cod_empresa)
                    ->where('AST.COD_ESTADO', 1)
                    ->where('MOV.COD_ESTADO', 1)
                    ->whereIn('AST.COD_CATEGORIA_TIPO_ASIENTO', ['TAS0000000000001', 'TAS0000000000002'])
                    ->select(
                        'MOV.DOCUMENTO_REF',
                        'MOV.COD_ASIENTO_MOVIMIENTO',
                        'AST.COD_ASIENTO',
                        'AST.FEC_ASIENTO',
                        'AST.TXT_CATEGORIA_TIPO_ASIENTO as TIPO_LIBRO',
                        'MOV.TXT_CUENTA_CONTABLE',
                        'MOV.CAN_DEBE_MN',
                        'MOV.CAN_HABER_MN',
                        'AST.TXT_GLOSA'
                    )
                    ->orderBy('AST.FEC_ASIENTO', 'asc')
                    ->orderBy('AST.COD_ASIENTO', 'asc')
                    ->get();

                foreach ($pagosDetalle as $pd) {
                    $ref = trim($pd->DOCUMENTO_REF);
                    if (!isset($listaDetallePagos[$ref])) {
                        $listaDetallePagos[$ref] = [];
                    }
                    $debe = (float)$pd->CAN_DEBE_MN;
                    $haber = (float)$pd->CAN_HABER_MN;
                    $listaDetallePagos[$ref][] = [
                        'cod_movimiento' => trim($pd->COD_ASIENTO_MOVIMIENTO),
                        'asiento'        => trim($pd->COD_ASIENTO),
                        'fecha'          => $pd->FEC_ASIENTO ? date('d/m/Y', strtotime($pd->FEC_ASIENTO)) : '-',
                        'libro'          => trim($pd->TIPO_LIBRO),
                        'cuenta'         => trim($pd->TXT_CUENTA_CONTABLE),
                        'debe'           => $debe > 0 ? number_format($debe, 2, '.', ',') : '0.00',
                        'haber'          => $haber > 0 ? number_format($haber, 2, '.', ',') : '0.00',
                        'glosa'          => trim($pd->TXT_GLOSA)
                    ];
                }

                // Resumen agrupado
                $subAcum = DB::table('WEB.asientomovimientos as MOV')
                    ->join('WEB.asientos as AST', 'AST.COD_ASIENTO', '=', 'MOV.COD_ASIENTO')
                    ->whereIn('MOV.DOCUMENTO_REF', $chunk)
                    ->where('AST.COD_EMPR', $cod_empresa)
                    ->where('AST.COD_ESTADO', 1)
                    ->where('MOV.COD_ESTADO', 1)
                    ->whereIn('AST.COD_CATEGORIA_TIPO_ASIENTO', ['TAS0000000000001', 'TAS0000000000002'])
                    ->groupBy('MOV.DOCUMENTO_REF')
                    ->select(
                        'MOV.DOCUMENTO_REF',
                        DB::raw('SUM(MOV.CAN_DEBE_MN) as TOTAL_DEBE_PAGOS'),
                        DB::raw('SUM(MOV.CAN_HABER_MN) as TOTAL_HABER_PAGOS'),
                        DB::raw('COUNT(DISTINCT AST.COD_ASIENTO) as NRO_PAGOS')
                    )
                    ->get();
                foreach ($subAcum as $ac) {
                    $acumuladosPagos[trim($ac->DOCUMENTO_REF)] = $ac;
                }
            }
        }

        $data = [];
        $procesadosRef = [];

        foreach ($registros as $row) {
            $refKey = trim($row->DOCUMENTO_REF);

            // Si ya procesamos esta factura/referencia, no la duplicamos
            if (!empty($refKey) && isset($procesadosRef[$refKey])) {
                continue;
            }
            if (!empty($refKey)) {
                $procesadosRef[$refKey] = true;
            }

            $ctaPago = trim($row->CTA_PAGO);
            $ctaProv = trim($row->CTA_PROV);

            $debePago  = (float)$row->DEBE_PAGO_MN;
            $haberPago = (float)$row->HABER_PAGO_MN;
            $montoAsientoPago = ($debePago > 0) ? $debePago : $haberPago;

            $debeProv  = (float)$row->DEBE_PROV_MN;
            $haberProv = (float)$row->HABER_PROV_MN;
            $totalProv = ($debeProv > 0) ? $debeProv : $haberProv;

            // Totales acumulados de todos los pagos de este comprobante
            $acum = isset($acumuladosPagos[$refKey]) ? $acumuladosPagos[$refKey] : null;
            $totalCobradoPagado = 0;
            $nroPagos = 1;
            if ($acum) {
                $totalDebeAcum = (float)$acum->TOTAL_DEBE_PAGOS;
                $totalHaberAcum = (float)$acum->TOTAL_HABER_PAGOS;
                $totalCobradoPagado = ($totalDebeAcum > 0) ? $totalDebeAcum : $totalHaberAcum;
                $nroPagos = (int)$acum->NRO_PAGOS;
            } else {
                $totalCobradoPagado = $montoAsientoPago;
            }

            // Filtro por Estado de Neteo
            $filtro_estado_neteo = trim($request->input('filtro_estado_neteo', ''));

            // Saldo pendiente del comprobante
            $filtro_estado_neteo = trim($request->input('filtro_estado_neteo', ''));
            $saldoDoc = $totalProv - $totalCobradoPagado;
            if (abs($saldoDoc) < 0.01) {
                $saldoDoc = 0;
            }

            // Aplicar filtro de saldos en Excel
            if ($filtro_estado_neteo === 'PENDIENTE' && $saldoDoc <= 0) {
                continue;
            }
            if ($filtro_estado_neteo === 'NETEADO' && $saldoDoc != 0) {
                continue;
            }

            // Aplicar filtro de saldos
            if ($filtro_estado_neteo === 'PENDIENTE' && $saldoDoc <= 0) {
                continue;
            }
            if ($filtro_estado_neteo === 'NETEADO' && $saldoDoc != 0) {
                continue;
            }

            // Comprobante formato Serie-Doc
            $serieProv = trim($row->SERIE_PROV);
            $docProv = trim($row->DOC_PROV);
            $tipoDocProv = trim($row->TIPO_DOC_PROV);
            $abrevTipoProv = !empty($tipoDocProv) ? substr($tipoDocProv, 0, 3) . '. ' : '';
            $serieDocProv = (!empty($serieProv) || !empty($docProv)) ? ($serieProv . ($serieProv && $docProv ? '-' : '') . $docProv) : '';
            $docTxtProv = !empty($serieDocProv)
                ? ($abrevTipoProv ? $abrevTipoProv . ' / ' . $serieDocProv : $serieDocProv)
                : (!empty($tipoDocProv) ? $tipoDocProv : '-');

            // Neteo y Comparación
            $esMismaCuenta = (!empty($ctaPago) && !empty($ctaProv) && $ctaPago === $ctaProv);
            
            // Estado de cuenta
            $estadoCuenta = $esMismaCuenta ? 'CORRECTA' : 'DISCREPANCIA';

            // Estado de cancelación
            $estadoCancelacion = '';
            if ($saldoDoc == 0) {
                $estadoCancelacion = ($nroPagos > 1) ? 'NETEADO AL 100% (' . $nroPagos . ' PAGOS)' : 'NETEADO AL 100%';
            } elseif ($saldoDoc > 0) {
                $estadoCancelacion = 'AMORTIZACIÓN (SALDO PENDIENTE)';
            } else {
                $estadoCancelacion = 'PAGO EN EXCESO';
            }

            $data[] = [
                // PAGO
                'FEC_PAGO'             => $row->FEC_PAGO ? date('d/m/Y', strtotime($row->FEC_PAGO)) : '-',
                'ASIENTO_PAGO'         => trim($row->ASIENTO_PAGO),
                'AUX_PAGO'             => trim($row->AUX_PAGO) ?: '-',
                'CTA_PAGO'             => $ctaPago ?: '-',
                'DEBE_PAGO'            => $debePago > 0 ? number_format($debePago, 2, '.', ',') : '0.00',
                'HABER_PAGO'           => $haberPago > 0 ? number_format($haberPago, 2, '.', ',') : '0.00',
                'MONTO_PAGO'           => number_format($montoAsientoPago, 2, '.', ','),
                'DEBE_PAGO_RAW'        => $debePago,
                'HABER_PAGO_RAW'       => $haberPago,
                'MONTO_PAGO_RAW'       => $montoAsientoPago,
                // REFERENCIA
                'DOCUMENTO_REF'        => $refKey ?: '-',
                // PROVISIÓN
                'FEC_PROV'             => $row->FEC_PROV ? date('d/m/Y', strtotime($row->FEC_PROV)) : '-',
                'ASIENTO_PROV'         => trim($row->ASIENTO_PROV) ?: '-',
                'DOCUMENTO_PROV_TXT'   => $docTxtProv,
                'RUC_CLI'              => trim($row->RUC_PROV) ?: (trim($row->RUC_PAGO) ?: '-'),
                'TXT_EMPR_CLI'         => trim($row->EMPR_PROV) ?: (trim($row->EMPR_PAGO) ?: '-'),
                'CTA_PROV'             => $ctaProv ?: '(Sin Provisión)',
                'DEBE_PROV'            => $debeProv > 0 ? number_format($debeProv, 2, '.', ',') : '0.00',
                'HABER_PROV'           => $haberProv > 0 ? number_format($haberProv, 2, '.', ',') : '0.00',
                'TOTAL_PROV'           => number_format($totalProv, 2, '.', ','),
                'DEBE_PROV_RAW'        => $debeProv,
                'HABER_PROV_RAW'       => $haberProv,
                'TOTAL_PROV_RAW'       => $totalProv,
                // AUDITORÍA Y SALDOS
                'TOTAL_PAGADO_ACUM'    => number_format($totalCobradoPagado, 2, '.', ','),
                'TOTAL_PAGADO_RAW'     => $totalCobradoPagado,
                'SALDO_DOC'            => number_format($saldoDoc, 2, '.', ','),
                'SALDO_DOC_RAW'        => $saldoDoc,
                'NRO_PAGOS'            => $nroPagos,
                'LISTA_PAGOS'          => isset($listaDetallePagos[$refKey]) ? $listaDetallePagos[$refKey] : [],
                'ESTADO_CUENTA'        => $estadoCuenta,
                'ESTADO_CANCELACION'   => $estadoCancelacion
            ];
        }

        return Response::json(['data' => $data]);
    }

    /**
     * Exportación ordenada y entendible a Excel (Spout)
     */
    public function actionDescargarExcel(Request $request)
    {
        set_time_limit(0);
        ini_set("memory_limit", -1);

        $cod_empresa = Session::get('empresas_meta')->COD_EMPR;
        $nom_empresa = Session::get('empresas_meta')->NOM_EMPR;
        $query = $this->construirConsultaNeteo($request, $cod_empresa);

        $registros = $query->select(
            'AST_PAGO.COD_ASIENTO as ASIENTO_PAGO',
            'AST_PAGO.FEC_ASIENTO as FEC_PAGO',
            'AST_PAGO.TXT_CATEGORIA_TIPO_ASIENTO as AUX_PAGO',
            'MOV_PAGO.TXT_CUENTA_CONTABLE as CTA_PAGO',
            'MOV_PAGO.CAN_DEBE_MN as DEBE_PAGO_MN',
            'MOV_PAGO.CAN_HABER_MN as HABER_PAGO_MN',
            'MOV_PAGO.DOCUMENTO_REF',
            'AST_PAGO.TXT_GLOSA as GLOSA_PAGO',
            'EMP_PAGO.NRO_DOCUMENTO as RUC_PAGO',
            'AST_PAGO.TXT_EMPR_CLI as EMPR_PAGO',
            'AST_PROV.COD_ASIENTO as ASIENTO_PROV',
            'AST_PROV.FEC_ASIENTO as FEC_PROV',
            'AST_PROV.TXT_CATEGORIA_TIPO_ASIENTO as AUX_PROV',
            'AST_PROV.TXT_CATEGORIA_TIPO_DOCUMENTO as TIPO_DOC_PROV',
            'AST_PROV.NRO_SERIE as SERIE_PROV',
            'AST_PROV.NRO_DOC as DOC_PROV',
            'AST_PROV.TXT_REFERENCIA as REF_PROV',
            'AST_PROV.TXT_GLOSA as GLOSA_PROV',
            'EMP_PROV.NRO_DOCUMENTO as RUC_PROV',
            'AST_PROV.TXT_EMPR_CLI as EMPR_PROV',
            'MOV_PROV.TXT_CUENTA_CONTABLE as CTA_PROV',
            'MOV_PROV.CAN_DEBE_MN as DEBE_PROV_MN',
            'MOV_PROV.CAN_HABER_MN as HABER_PROV_MN'
        )
        ->orderBy('AST_PAGO.FEC_ASIENTO', 'asc')
        ->orderBy('AST_PAGO.COD_ASIENTO', 'asc')
        ->get();

        // Acumulados de pagos y detalle de movimientos de pago para Excel
        $docRefs = $registros->pluck('DOCUMENTO_REF')->filter()->unique()->values()->toArray();
        $acumuladosPagos = [];
        $listaDetallePagosExcel = [];

        if (!empty($docRefs)) {
            $chunks = array_chunk($docRefs, 1500);
            foreach ($chunks as $chunk) {
                // Detalle de movimientos de pagos
                $pagosDetalle = DB::table('WEB.asientomovimientos as MOV')
                    ->join('WEB.asientos as AST', 'AST.COD_ASIENTO', '=', 'MOV.COD_ASIENTO')
                    ->whereIn('MOV.DOCUMENTO_REF', $chunk)
                    ->where('AST.COD_EMPR', $cod_empresa)
                    ->where('AST.COD_ESTADO', 1)
                    ->where('MOV.COD_ESTADO', 1)
                    ->whereIn('AST.COD_CATEGORIA_TIPO_ASIENTO', ['TAS0000000000001', 'TAS0000000000002'])
                    ->select(
                        'MOV.DOCUMENTO_REF',
                        'MOV.COD_ASIENTO_MOVIMIENTO',
                        'AST.COD_ASIENTO',
                        'AST.FEC_ASIENTO',
                        'AST.TXT_CATEGORIA_TIPO_ASIENTO as TIPO_LIBRO',
                        'MOV.TXT_CUENTA_CONTABLE',
                        'MOV.CAN_DEBE_MN',
                        'MOV.CAN_HABER_MN',
                        'AST.TXT_GLOSA'
                    )
                    ->orderBy('AST.FEC_ASIENTO', 'asc')
                    ->orderBy('AST.COD_ASIENTO', 'asc')
                    ->get();

                foreach ($pagosDetalle as $pd) {
                    $ref = trim($pd->DOCUMENTO_REF);
                    if (!isset($listaDetallePagosExcel[$ref])) {
                        $listaDetallePagosExcel[$ref] = [];
                    }
                    $listaDetallePagosExcel[$ref][] = $pd;
                }

                $subAcum = DB::table('WEB.asientomovimientos as MOV')
                    ->join('WEB.asientos as AST', 'AST.COD_ASIENTO', '=', 'MOV.COD_ASIENTO')
                    ->whereIn('MOV.DOCUMENTO_REF', $chunk)
                    ->where('AST.COD_EMPR', $cod_empresa)
                    ->where('AST.COD_ESTADO', 1)
                    ->where('MOV.COD_ESTADO', 1)
                    ->whereIn('AST.COD_CATEGORIA_TIPO_ASIENTO', ['TAS0000000000001', 'TAS0000000000002'])
                    ->groupBy('MOV.DOCUMENTO_REF')
                    ->select(
                        'MOV.DOCUMENTO_REF',
                        DB::raw('SUM(MOV.CAN_DEBE_MN) as TOTAL_DEBE_PAGOS'),
                        DB::raw('SUM(MOV.CAN_HABER_MN) as TOTAL_HABER_PAGOS'),
                        DB::raw('COUNT(DISTINCT AST.COD_ASIENTO) as NRO_PAGOS')
                    )
                    ->get();
                foreach ($subAcum as $ac) {
                    $acumuladosPagos[trim($ac->DOCUMENTO_REF)] = $ac;
                }
            }
        }

        $fileName = 'Neteo_Caja_Bancos_' . date('Ymd_His') . '.xlsx';
        $exportDir = storage_path('diario/exportar');
        if (!file_exists($exportDir)) {
            mkdir($exportDir, 0777, true);
        }
        $filePath = $exportDir . '/' . $fileName;

        $writer = WriterEntityFactory::createXLSXWriter();
        $writer->openToFile($filePath);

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

        $styleHeaderPago = (new StyleBuilder())
            ->setFontName('Calibri')
            ->setFontBold()
            ->setFontSize(9)
            ->setFontColor(Color::WHITE)
            ->setBackgroundColor(Color::rgb(30, 58, 138))
            ->setCellAlignment(CellAlignment::CENTER)
            ->setBorder($border)
            ->build();

        $styleHeaderProv = (new StyleBuilder())
            ->setFontName('Calibri')
            ->setFontBold()
            ->setFontSize(9)
            ->setFontColor(Color::WHITE)
            ->setBackgroundColor(Color::rgb(14, 116, 144))
            ->setCellAlignment(CellAlignment::CENTER)
            ->setBorder($border)
            ->build();

        $styleHeaderAudit = (new StyleBuilder())
            ->setFontName('Calibri')
            ->setFontBold()
            ->setFontSize(9)
            ->setFontColor(Color::WHITE)
            ->setBackgroundColor(Color::rgb(15, 23, 42))
            ->setCellAlignment(CellAlignment::CENTER)
            ->setBorder($border)
            ->build();

        $styleData = (new StyleBuilder())
            ->setFontName('Calibri')
            ->setFontSize(9)
            ->setFontColor(Color::BLACK)
            ->setBorder($border)
            ->build();

        $styleCenter = (new StyleBuilder())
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

        $styleOk = (new StyleBuilder())
            ->setFontName('Calibri')
            ->setFontBold()
            ->setFontSize(9)
            ->setFontColor(Color::rgb(21, 128, 61))
            ->setBackgroundColor(Color::rgb(220, 252, 231))
            ->setCellAlignment(CellAlignment::CENTER)
            ->setBorder($border)
            ->build();

        $styleAlerta = (new StyleBuilder())
            ->setFontName('Calibri')
            ->setFontBold()
            ->setFontSize(9)
            ->setFontColor(Color::rgb(185, 28, 28))
            ->setBackgroundColor(Color::rgb(254, 226, 226))
            ->setCellAlignment(CellAlignment::CENTER)
            ->setBorder($border)
            ->build();

        $styleDetalleHeader = (new StyleBuilder())
            ->setFontName('Calibri')
            ->setFontBold()
            ->setFontSize(8)
            ->setFontColor(Color::BLACK)
            ->setBackgroundColor(Color::rgb(241, 245, 249))
            ->setCellAlignment(CellAlignment::CENTER)
            ->setBorder($border)
            ->build();

        $styleDetalleData = (new StyleBuilder())
            ->setFontName('Calibri')
            ->setFontSize(8)
            ->setFontColor(Color::rgb(71, 85, 105))
            ->setBackgroundColor(Color::rgb(248, 250, 252))
            ->setBorder($border)
            ->build();

        $styleDetalleCenter = (new StyleBuilder())
            ->setFontName('Calibri')
            ->setFontSize(8)
            ->setFontColor(Color::rgb(71, 85, 105))
            ->setBackgroundColor(Color::rgb(248, 250, 252))
            ->setCellAlignment(CellAlignment::CENTER)
            ->setBorder($border)
            ->build();

        $styleDetalleNumber = (new StyleBuilder())
            ->setFontName('Calibri')
            ->setFontSize(8)
            ->setFontColor(Color::rgb(71, 85, 105))
            ->setBackgroundColor(Color::rgb(248, 250, 252))
            ->setCellAlignment(CellAlignment::RIGHT)
            ->setBorder($border)
            ->build();

        $styleDetalleTotal = (new StyleBuilder())
            ->setFontName('Calibri')
            ->setFontBold()
            ->setFontSize(8)
            ->setFontColor(Color::BLACK)
            ->setBackgroundColor(Color::rgb(226, 232, 240))
            ->setBorder($border)
            ->build();

        // Títulos de cabecera
        $writer->addRow(WriterEntityFactory::createRow([
            WriterEntityFactory::createCell($nom_empresa, $styleTitle)
        ]));
        $writer->addRow(WriterEntityFactory::createRow([
            WriterEntityFactory::createCell('REPORTE AUDITORÍA DE NETEO: CAJA Y BANCOS VS PROVISIONES', $styleTitle)
        ]));
        $writer->addRow(WriterEntityFactory::createRow([
            WriterEntityFactory::createCell('Fecha de Emisión: ' . date('d/m/Y H:i:s'))
        ]));
        $writer->addRow(WriterEntityFactory::createRow([]));

        // Encabezados
        $headers = [
            WriterEntityFactory::createCell('Fec. Pago', $styleHeaderPago),
            WriterEntityFactory::createCell('Asiento Pago', $styleHeaderPago),
            WriterEntityFactory::createCell('Libro Pago', $styleHeaderPago),
            WriterEntityFactory::createCell('Cuenta Pago', $styleHeaderPago),
            WriterEntityFactory::createCell('Debe Pago S/', $styleHeaderPago),
            WriterEntityFactory::createCell('Haber Pago S/', $styleHeaderPago),

            WriterEntityFactory::createCell('Doc. Referencial', $styleHeaderAudit),

            WriterEntityFactory::createCell('Fec. Prov.', $styleHeaderProv),
            WriterEntityFactory::createCell('Asiento Prov.', $styleHeaderProv),
            WriterEntityFactory::createCell('Comprobante Prov.', $styleHeaderProv),
            WriterEntityFactory::createCell('R.U.C.', $styleHeaderProv),
            WriterEntityFactory::createCell('Razón Social', $styleHeaderProv),
            WriterEntityFactory::createCell('Cuenta Provisión', $styleHeaderProv),
            WriterEntityFactory::createCell('Debe Prov. S/', $styleHeaderProv),
            WriterEntityFactory::createCell('Haber Prov. S/', $styleHeaderProv),

            WriterEntityFactory::createCell('Total Cobrado/Pagado S/', $styleHeaderAudit),
            WriterEntityFactory::createCell('Saldo Pendiente S/', $styleHeaderAudit),
            WriterEntityFactory::createCell('Misma Cuenta', $styleHeaderAudit),
            WriterEntityFactory::createCell('Estado Neteo', $styleHeaderAudit),
        ];
        $writer->addRow(WriterEntityFactory::createRow($headers));

        $totalDebePago = 0;
        $totalHaberPago = 0;
        $procesadosRefExcel = [];

        foreach ($registros as $row) {
            $refKey = trim($row->DOCUMENTO_REF);

            // Evitar duplicidad de comprobante en Excel
            if (!empty($refKey) && isset($procesadosRefExcel[$refKey])) {
                continue;
            }
            if (!empty($refKey)) {
                $procesadosRefExcel[$refKey] = true;
            }

            $ctaPago = trim($row->CTA_PAGO);
            $ctaProv = trim($row->CTA_PROV);

            $debePago  = (float)$row->DEBE_PAGO_MN;
            $haberPago = (float)$row->HABER_PAGO_MN;
            $montoAsientoPago = ($debePago > 0) ? $debePago : $haberPago;

            $debeProv  = (float)$row->DEBE_PROV_MN;
            $haberProv = (float)$row->HABER_PROV_MN;
            $totalProv = ($debeProv > 0) ? $debeProv : $haberProv;

            $totalDebePago  += $debePago;
            $totalHaberPago += $haberPago;

            $refKey = trim($row->DOCUMENTO_REF);
            $acum = isset($acumuladosPagos[$refKey]) ? $acumuladosPagos[$refKey] : null;
            $totalCobradoPagado = 0;
            $nroPagos = 1;
            if ($acum) {
                $totalDebeAcum = (float)$acum->TOTAL_DEBE_PAGOS;
                $totalHaberAcum = (float)$acum->TOTAL_HABER_PAGOS;
                $totalCobradoPagado = ($totalDebeAcum > 0) ? $totalDebeAcum : $totalHaberAcum;
                $nroPagos = (int)$acum->NRO_PAGOS;
            } else {
                $totalCobradoPagado = $montoAsientoPago;
            }

            $filtro_estado_neteo = trim($request->input('filtro_estado_neteo', ''));
            $saldoDoc = $totalProv - $totalCobradoPagado;
            if (abs($saldoDoc) < 0.01) {
                $saldoDoc = 0;
            }

            // Aplicar filtro de saldos en Excel
            if ($filtro_estado_neteo === 'PENDIENTE' && $saldoDoc <= 0) {
                continue;
            }
            if ($filtro_estado_neteo === 'NETEADO' && $saldoDoc != 0) {
                continue;
            }

            $serieProv = trim($row->SERIE_PROV);
            $docProv = trim($row->DOC_PROV);
            $tipoDocProv = trim($row->TIPO_DOC_PROV);
            $abrevTipoProv = !empty($tipoDocProv) ? substr($tipoDocProv, 0, 3) . '. ' : '';
            $serieDocProv = (!empty($serieProv) || !empty($docProv)) ? ($serieProv . ($serieProv && $docProv ? '-' : '') . $docProv) : '';
            $docTxtProv = !empty($serieDocProv)
                ? ($abrevTipoProv ? $abrevTipoProv . ' / ' . $serieDocProv : $serieDocProv)
                : (!empty($tipoDocProv) ? $tipoDocProv : '-');

            $esMismaCuenta = (!empty($ctaPago) && !empty($ctaProv) && $ctaPago === $ctaProv);
            $styleCuenta = $esMismaCuenta ? $styleOk : $styleAlerta;

            $estadoCancelacion = '';
            if ($saldoDoc == 0) {
                $estadoCancelacion = ($nroPagos > 1) ? 'NETEADO AL 100% (' . $nroPagos . ' PAGOS)' : 'NETEADO AL 100%';
            } elseif ($saldoDoc > 0) {
                $estadoCancelacion = 'AMORTIZACIÓN (SALDO PENDIENTE)';
            } else {
                $estadoCancelacion = 'PAGO EN EXCESO';
            }

            $styleNeteo = ($saldoDoc == 0 && $esMismaCuenta) ? $styleOk : $styleAlerta;

            $fila = [
                WriterEntityFactory::createCell($row->FEC_PAGO ? date('d/m/Y', strtotime($row->FEC_PAGO)) : '-', $styleCenter),
                WriterEntityFactory::createCell(trim($row->ASIENTO_PAGO), $styleCenter),
                WriterEntityFactory::createCell(trim($row->AUX_PAGO), $styleCenter),
                WriterEntityFactory::createCell($ctaPago ?: '-', $styleCenter),
                WriterEntityFactory::createCell(number_format($debePago, 2, '.', ''), $styleNumber),
                WriterEntityFactory::createCell(number_format($haberPago, 2, '.', ''), $styleNumber),

                WriterEntityFactory::createCell($refKey, $styleCenter),

                WriterEntityFactory::createCell($row->FEC_PROV ? date('d/m/Y', strtotime($row->FEC_PROV)) : '-', $styleCenter),
                WriterEntityFactory::createCell(trim($row->ASIENTO_PROV), $styleCenter),
                WriterEntityFactory::createCell($docTxtProv, $styleData),
                WriterEntityFactory::createCell(trim($row->RUC_PROV) ?: (trim($row->RUC_PAGO) ?: '-'), $styleCenter),
                WriterEntityFactory::createCell(trim($row->EMPR_PROV) ?: (trim($row->EMPR_PAGO) ?: '-'), $styleData),
                WriterEntityFactory::createCell($ctaProv ?: '(Sin provisión)', $styleCenter),
                WriterEntityFactory::createCell(number_format($debeProv, 2, '.', ''), $styleNumber),
                WriterEntityFactory::createCell(number_format($haberProv, 2, '.', ''), $styleNumber),

                WriterEntityFactory::createCell(number_format($totalCobradoPagado, 2, '.', ''), $styleNumber),
                WriterEntityFactory::createCell(number_format($saldoDoc, 2, '.', ''), $styleNumber),
                WriterEntityFactory::createCell($esMismaCuenta ? 'SÍ' : 'DISCREPANCIA', $styleCuenta),
                WriterEntityFactory::createCell($estadoCancelacion, $styleNeteo),
            ];

            $writer->addRow(WriterEntityFactory::createRow($fila));

            // Si tiene más de un pago (o para detalle completo), agregar los movimientos de pago en Excel
            if (isset($listaDetallePagosExcel[$refKey]) && count($listaDetallePagosExcel[$refKey]) > 0) {
                $subTotalDebeMov = 0;
                $subTotalHaberMov = 0;

                foreach ($listaDetallePagosExcel[$refKey] as $dp) {
                    $mDebe = (float)$dp->CAN_DEBE_MN;
                    $mHaber = (float)$dp->CAN_HABER_MN;
                    $subTotalDebeMov += $mDebe;
                    $subTotalHaberMov += $mHaber;

                    $glosaLimpia = preg_replace('/\s+/', ' ', trim($dp->TXT_GLOSA)); // Sin saltos de línea gigantes
                    if (strlen($glosaLimpia) > 130) {
                        $glosaLimpia = substr($glosaLimpia, 0, 127) . '...';
                    }

                    $filaSubPago = [
                        WriterEntityFactory::createCell('  ↳ ' . ($dp->FEC_ASIENTO ? date('d/m/Y', strtotime($dp->FEC_ASIENTO)) : '-'), $styleDetalleCenter),
                        WriterEntityFactory::createCell(trim($dp->COD_ASIENTO), $styleDetalleCenter),
                        WriterEntityFactory::createCell(trim($dp->TIPO_LIBRO), $styleDetalleCenter),
                        WriterEntityFactory::createCell(trim($dp->TXT_CUENTA_CONTABLE), $styleDetalleCenter),
                        WriterEntityFactory::createCell($mDebe > 0 ? number_format($mDebe, 2, '.', '') : '', $styleDetalleNumber),
                        WriterEntityFactory::createCell($mHaber > 0 ? number_format($mHaber, 2, '.', '') : '', $styleDetalleNumber),
                        WriterEntityFactory::createCell(trim($dp->COD_ASIENTO_MOVIMIENTO), $styleDetalleCenter), // Movimiento
                        WriterEntityFactory::createCell($glosaLimpia, $styleDetalleData),
                        WriterEntityFactory::createCell('', $styleDetalleData),
                        WriterEntityFactory::createCell('', $styleDetalleData),
                        WriterEntityFactory::createCell('', $styleDetalleData),
                        WriterEntityFactory::createCell('', $styleDetalleData),
                        WriterEntityFactory::createCell('', $styleDetalleData),
                        WriterEntityFactory::createCell('', $styleDetalleData),
                        WriterEntityFactory::createCell('', $styleDetalleData),
                        WriterEntityFactory::createCell('', $styleDetalleData),
                        WriterEntityFactory::createCell('', $styleDetalleData),
                        WriterEntityFactory::createCell('', $styleDetalleData),
                        WriterEntityFactory::createCell('', $styleDetalleData),
                    ];
                    $writer->addRow(WriterEntityFactory::createRow($filaSubPago));
                }

                // Fila de Suma Total del Desglose en Excel
                $filaSubTotal = [
                    WriterEntityFactory::createCell('  TOTAL ASIENTO / PAGOS (' . count($listaDetallePagosExcel[$refKey]) . '):', $styleDetalleTotal),
                    WriterEntityFactory::createCell('', $styleDetalleTotal),
                    WriterEntityFactory::createCell('', $styleDetalleTotal),
                    WriterEntityFactory::createCell('', $styleDetalleTotal),
                    WriterEntityFactory::createCell($subTotalDebeMov > 0 ? number_format($subTotalDebeMov, 2, '.', '') : '0.00', $styleDetalleTotal),
                    WriterEntityFactory::createCell($subTotalHaberMov > 0 ? number_format($subTotalHaberMov, 2, '.', '') : '0.00', $styleDetalleTotal),
                    WriterEntityFactory::createCell('TOTAL: S/ ' . number_format(($subTotalDebeMov > 0 ? $subTotalDebeMov : $subTotalHaberMov), 2, '.', ''), $styleDetalleTotal),
                    WriterEntityFactory::createCell($saldoDoc == 0 ? 'NETEADO AL 100%' : 'SALDO PENDIENTE: S/ ' . number_format($saldoDoc, 2, '.', ''), $styleDetalleTotal),
                    WriterEntityFactory::createCell('', $styleDetalleTotal),
                    WriterEntityFactory::createCell('', $styleDetalleTotal),
                    WriterEntityFactory::createCell('', $styleDetalleTotal),
                    WriterEntityFactory::createCell('', $styleDetalleTotal),
                    WriterEntityFactory::createCell('', $styleDetalleTotal),
                    WriterEntityFactory::createCell('', $styleDetalleTotal),
                    WriterEntityFactory::createCell('', $styleDetalleTotal),
                    WriterEntityFactory::createCell('', $styleDetalleTotal),
                    WriterEntityFactory::createCell('', $styleDetalleTotal),
                    WriterEntityFactory::createCell('', $styleDetalleTotal),
                    WriterEntityFactory::createCell('', $styleDetalleTotal),
                ];
                $writer->addRow(WriterEntityFactory::createRow($filaSubTotal));
            }
        }

        // Totales
        $styleTotal = (new StyleBuilder())
            ->setFontName('Calibri')
            ->setFontBold()
            ->setFontSize(9)
            ->setFontColor(Color::BLACK)
            ->setBackgroundColor(Color::rgb(255, 242, 204))
            ->setCellAlignment(CellAlignment::RIGHT)
            ->setBorder($border)
            ->build();

        $filaTotales = [
            WriterEntityFactory::createCell('TOTALES', $styleTotal),
            WriterEntityFactory::createCell('', $styleTotal),
            WriterEntityFactory::createCell('', $styleTotal),
            WriterEntityFactory::createCell('', $styleTotal),
            WriterEntityFactory::createCell(number_format($totalDebePago, 2, '.', ''), $styleTotal),
            WriterEntityFactory::createCell(number_format($totalHaberPago, 2, '.', ''), $styleTotal),
            WriterEntityFactory::createCell('', $styleTotal),
            WriterEntityFactory::createCell('', $styleTotal),
            WriterEntityFactory::createCell('', $styleTotal),
            WriterEntityFactory::createCell('', $styleTotal),
            WriterEntityFactory::createCell('', $styleTotal),
            WriterEntityFactory::createCell('', $styleTotal),
            WriterEntityFactory::createCell('', $styleTotal),
            WriterEntityFactory::createCell('', $styleTotal),
            WriterEntityFactory::createCell('', $styleTotal),
            WriterEntityFactory::createCell('', $styleTotal),
            WriterEntityFactory::createCell('', $styleTotal),
            WriterEntityFactory::createCell('', $styleTotal),
        ];
        $writer->addRow(WriterEntityFactory::createRow($filaTotales));

        $writer->close();

        return Response::download($filePath)->deleteFileAfterSend(true);
    }
}
