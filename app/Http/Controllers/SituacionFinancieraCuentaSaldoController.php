<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Traits\GeneralesTraits;
use App\Traits\CuentaSaldosTraits;
use App\Traits\PlanContableTraits;
use App\Traits\ReporteVentaTraits;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Session;
use View;
use PDO;

class SituacionFinancieraCuentaSaldoController extends Controller
{
    use GeneralesTraits;
    use CuentaSaldosTraits;
    use PlanContableTraits;
    use ReporteVentaTraits;

    /**
     * Obtiene el mapa de saldos desde WEB.REPORTE_DIV_SALDOS
     * Filtros:
     * - Fecha corte = Fecha fin del periodo final
     * - Tipo Reporte = 'A' (X Cobrar)
     * - FECHA_DOC dentro del rango [$f_inicio, $f_fin]
    /**
     * Obtiene y cachea los datos de WEB.REPORTE_DIV_SALDOS
     * Guarda en caché:
     * 1) El mapa total de saldos por titular: 'div_saldos_map_...'
     * 2) El desglose completo de filas por titular: 'div_saldos_detalle_...'
     */
    private function getDivSaldosData($cod_empr, $f_inicio, $f_fin, $force = false)
    {
        $cacheKey = 'div_saldos_bundle_' . $cod_empr . '_' . str_replace('-', '', $f_inicio) . '_' . str_replace('-', '', $f_fin);

        if ($force) {
            Cache::forget($cacheKey);
        }

        return Cache::remember($cacheKey, 120, function () use ($cod_empr, $f_inicio, $f_fin) {
            // fecha_inicio = $f_fin, fecha_fin = $f_fin (fecha de corte), tipo = 'A' (X Cobrar)
            $rows = $this->obtener_tabla_div_saldos($f_fin, $f_fin, $cod_empr, 'A');

            $map_totales = [];
            $detalle_por_titular = [];

            foreach ($rows as $item) {
                $fdoc_str = trim($item['FECHA_DOC'] ?? '');
                if ($fdoc_str === 'NO EXISTE DOC ASOCIADO' || empty($fdoc_str)) {
                    continue;
                }

                $dt = \DateTime::createFromFormat('d/m/Y', $fdoc_str);
                if (!$dt) {
                    continue;
                }

                $fdoc_ymd = $dt->format('Y-m-d');
                if ($fdoc_ymd >= $f_inicio && $fdoc_ymd <= $f_fin) {
                    $titular = trim($item['TITULAR_DIV'] ?? '');

                    $total_doc       = $this->toFloat($item['TOTAL_DOC'] ?? 0);
                    $total_nc        = $this->toFloat($item['TOTAL NC'] ?? $item['TOTAL_NC'] ?? 0);
                    $total_nd        = $this->toFloat($item['TOTAL ND'] ?? $item['TOTAL_ND'] ?? 0);
                    $can_amortizado  = $this->toFloat($item['CAN_AMORTIZADO'] ?? 0);
                    $por_cobrar_doc  = (float) ($total_doc - $total_nc + $total_nd - $can_amortizado);

                    if (!isset($map_totales[$titular])) {
                        $map_totales[$titular] = 0.0;
                    }
                    $map_totales[$titular] += $por_cobrar_doc;

                    $titular_key = mb_strtoupper($titular, 'UTF-8');
                    $detalle_por_titular[$titular_key][] = (object) [
                        'NRO_CONTRATO'           => $item['NRO_CONTRATO'] ?? '',
                        'COD_DIV'                => $item['COD_DIV'] ?? '',
                        'NRO_DIV'                => $item['NRO_DIV'] ?? '',
                        'FECHA_DIV'              => $item['FECHA_DIV'] ?? '',
                        'FECHA_VEN_DIV'          => $item['FECHA_VEN_DIV'] ?? '',
                        'TITULAR_DIV'            => $item['TITULAR_DIV'] ?? '',
                        'IMPORTE_DIV'            => $this->toFloat($item['IMPORTE_DIV'] ?? 0),
                        'TOTAL_NCI'              => $this->toFloat($item['TOTAL_NCI'] ?? 0),
                        'COBRADO'                => $this->toFloat($item['COBRADO'] ?? 0),
                        'POR_COBRAR'             => $this->toFloat($item['POR_COBRAR'] ?? 0),
                        'COD_DOCUMENTO_CTBLE'    => $item['COD_DOCUMENTO_CTBLE'] ?? '',
                        'TXT_CATEGORIA_TIPO_DOC' => $item['TXT_CATEGORIA_TIPO_DOC'] ?? '',
                        'NRO_SERIE'              => trim($item['NRO_SERIE'] ?? ''),
                        'NRO_DOC'                => trim($item['NRO_DOC'] ?? ''),
                        'FECHA_DOC'              => $item['FECHA_DOC'] ?? '',
                        'FECHA_VEN_DOC'          => $item['FECHA_VEN_DOC'] ?? '',
                        'TITULAR_DOC'            => $item['TITULAR_DOC'] ?? '',
                        'TOTAL_DOC'              => $total_doc,
                        'TOTAL_NC'               => $total_nc,
                        'TOTAL_ND'               => $total_nd,
                        'CAN_AMORTIZADO'         => $can_amortizado,
                        'POR_COBRAR_DOC'         => $por_cobrar_doc,
                    ];
                }
            }

            return [
                'totales' => $map_totales,
                'detalle' => $detalle_por_titular,
            ];
        });
    }

    private function getDivSaldosMap($cod_empr, $f_inicio, $f_fin, $force = false)
    {
        $data = $this->getDivSaldosData($cod_empr, $f_inicio, $f_fin, $force);
        return $data['totales'] ?? [];
    }

    /**
     * Obtiene y cachea los datos de RPS.REPORTE_CUENTAS_COBRAR_PAGAR_CONTABILIDAD
     * Filtros:
     * - IND_CP = 'P'
     * - TipoDocumento NOT IN ('CONTRATO DE TRANSPORTE DE CARGA', 'DOCUMENTO POR ESTIBA Y/O DESESTIBA', 'DOCUMENTO INTERNO SECADO')
     * - Monto = CAN_CAPITAL_SALDO + CAN_INTERES_SALDO
     */
    private function getPagarSaldo485Data($cod_empr, $f_fin_habilitacion, $force = false)
    {
        $cacheKey = 'pagar_saldo_485_bundle_' . $cod_empr . '_' . str_replace('-', '', $f_fin_habilitacion);

        if ($force) {
            Cache::forget($cacheKey);
        }

        return Cache::remember($cacheKey, 120, function () use ($cod_empr, $f_fin_habilitacion) {
            $fec_hab = date('Y-m-d 00:00:00', strtotime($f_fin_habilitacion));
            $tc = 3.14;
            $vacio = '';

            $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC RPS.REPORTE_CUENTAS_COBRAR_PAGAR_CONTABILIDAD
                @FEC_HABILITACION = ?,
                @TC_VENTA = ?,
                @TC_COMPRA = ?,
                @COD_EMPR = ?,
                @COD_CENTRO = ?,
                @COD_RESPONSABLE = ?,
                @COD_TIPO_CONTRATO = ?,
                @COD_TIPO_COBRAR_PAGAR = ?');

            $stmt->bindParam(1, $fec_hab, PDO::PARAM_STR);
            $stmt->bindParam(2, $tc, PDO::PARAM_STR);
            $stmt->bindParam(3, $tc, PDO::PARAM_STR);
            $stmt->bindParam(4, $cod_empr, PDO::PARAM_STR);
            $stmt->bindParam(5, $vacio, PDO::PARAM_STR);
            $stmt->bindParam(6, $vacio, PDO::PARAM_STR);
            $stmt->bindParam(7, $vacio, PDO::PARAM_STR);
            $stmt->bindParam(8, $vacio, PDO::PARAM_STR);
            $stmt->execute();
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $excluirTipos = [
                'CONTRATO DE TRANSPORTE DE CARGA',
                'DOCUMENTO POR ESTIBA Y/O DESESTIBA',
                'DOCUMENTO INTERNO SECADO'
            ];

            $map_totales = [];
            $detalle_por_titular = [];

            foreach ($rows as $item) {
                if (trim($item['IND_CP'] ?? '') !== 'P') {
                    continue;
                }

                $tipoDoc = trim($item['TipoDocumento'] ?? '');
                if (in_array($tipoDoc, $excluirTipos)) {
                    continue;
                }

                $nomCliente = trim($item['NOM_CLIENTE'] ?? '');
                if ($nomCliente === '') {
                    continue;
                }

                $capital = $this->toFloat($item['CAN_CAPITAL_SALDO'] ?? 0);
                $interes = $this->toFloat($item['CAN_INTERES_SALDO'] ?? 0);
                $monto = (float) ($capital + $interes);

                $key = mb_strtoupper($nomCliente, 'UTF-8');
                if (!isset($map_totales[$key])) {
                    $map_totales[$key] = 0.0;
                }
                $map_totales[$key] += $monto;

                $detalle_por_titular[$key][] = (object) array_merge($item, [
                    'MONTO_485' => $monto,
                    'CAN_CAPITAL_SALDO' => $capital,
                    'CAN_INTERES_SALDO' => $interes,
                ]);
            }

            return [
                'totales' => $map_totales,
                'detalle' => $detalle_por_titular,
            ];
        });
    }

    private function getPagarSaldo485Map($cod_empr, $f_fin_habilitacion, $force = false)
    {
        $data = $this->getPagarSaldo485Data($cod_empr, $f_fin_habilitacion, $force);
        return $data['totales'] ?? [];
    }

    private function getCachedReporteAdmin($cod_empr, $f_habilitacion, $force = false)
    {
        $cacheKey = 'pa_admin_' . $cod_empr . '_' . str_replace('-', '', $f_habilitacion);
        
        // Only invalidate when explicitly forced (period changed)
        if ($force) {
            Cache::forget($cacheKey);
        }

        // Cache for 60 min - SP takes ~3s so we don't want to call it on every request
        return Cache::remember($cacheKey, 60, function() use ($f_habilitacion, $cod_empr) {
            // Use the optimized SP (temp table + sp_executesql + OPTION RECOMPILE)
            return DB::select("SET NOCOUNT ON; EXEC WEB.OBTENER_REPORTE_ADMINISTRACION_OPT 
                @FEC_HABILITACION = ?, @TC_VENTA = 0, @TC_COMPRA = 0, @COD_EMPR = ?, 
                @COD_CENTRO = '', @COD_TIPO_COBRAR_PAGAR = '', @IND_RELACIONADA = ''", 
                [$f_habilitacion, $cod_empr]);
        });
    }

    private function toFloat($val)
    {
        // Si el valor ya es numérico (viene como float desde SQL Server) no hace falta str_replace
        if (is_float($val) || is_int($val)) return (float) $val;
        return (float) str_replace(',', '.', $val);
    }

    /**
     * Pre-construye el mapa PA agrupado por IND_CP y NOM_CLIENTE en un solo pase.
     * Así evitamos recalcular por cada nivel1 dentro de buildAgrupado.
     */
    private function buildPaMap($pa_colec)
    {
        // Resultado: ['C' => ['NomEmpresaX' => 1234.50, ...], 'P' => [...]]
        $map = ['C' => [], 'P' => []];

        foreach ($pa_colec as $item) {
            $ind = $item->IND_CP;
            if (!isset($map[$ind])) $map[$ind] = [];

            $nom = $item->NOM_CLIENTE;
            $monto = $this->toFloat($item->CAN_SALDO);
            if ($item->COD_MONEDA == 'MON0000000000002') {
                $monto = $monto * $this->toFloat($item->Tcambio);
            }

            if (!isset($map[$ind][$nom])) {
                $map[$ind][$nom] = 0.0;
            }
            $map[$ind][$nom] += $monto;
        }

        return $map;
    }

    private function buildAgrupado($rows_sf, $pa_colec, $periodo_fin_id, $div_saldos_map = null, $pagar_485_map = null)
    {
        $pa_map = !empty($pa_colec) ? $this->buildPaMap($pa_colec) : ['C' => [], 'P' => []];
        $agrupado = [];

        $curN1 = '';
        $curN2 = '';
        $curN3 = '';

        foreach ($rows_sf as $item) {
            $cab = trim($item['IND_CAB'] ?? '');
            $tit = trim($item['TITULO'] ?? '');
            
            if ($cab === 'B') {
                $curN1 = $tit;
                $curN2 = '';
                $curN3 = '';
            } elseif ($cab === 'C') {
                $curN2 = $tit;
                $curN3 = '';
            } elseif ($cab === 'D') {
                $curN3 = $tit;
            } elseif ($cab === 'E') {
                $emp = $tit;
                $monto = $this->toFloat($item[$periodo_fin_id] ?? 0);

                if (empty($curN1) || empty($curN2) || empty($curN3)) {
                    continue;
                }

                if (!isset($agrupado[$curN1])) {
                    $agrupado[$curN1] = ['total' => 0.0, 'grupos' => []];
                }
                $agrupado[$curN1]['total'] += $monto;

                if (!isset($agrupado[$curN1]['grupos'][$curN2])) {
                    $agrupado[$curN1]['grupos'][$curN2] = ['total' => 0.0, 'subgrupos' => []];
                }
                $agrupado[$curN1]['grupos'][$curN2]['total'] += $monto;

                if (!isset($agrupado[$curN1]['grupos'][$curN2]['subgrupos'][$curN3])) {
                    $agrupado[$curN1]['grupos'][$curN2]['subgrupos'][$curN3] = ['total' => 0.0, 'empresas' => []];
                }
                $agrupado[$curN1]['grupos'][$curN2]['subgrupos'][$curN3]['total'] += $monto;

                if (!isset($agrupado[$curN1]['grupos'][$curN2]['subgrupos'][$curN3]['empresas'][$emp])) {
                    $agrupado[$curN1]['grupos'][$curN2]['subgrupos'][$curN3]['empresas'][$emp] = [
                        'monto_view' => 0.0,
                        'div_saldos' => 0.0,
                        'pagar_485' => 0.0,
                        'saldo_total' => 0.0,
                        'diferencia' => 0.0,
                        'txt_cuenta_contable' => ''
                    ];
                }
                $agrupado[$curN1]['grupos'][$curN2]['subgrupos'][$curN3]['empresas'][$emp]['monto_view'] += $monto;
            }
        }

        // Post-process to calculate DIV Saldos, Pagar 485, Saldo Total and differences
        foreach ($agrupado as $n1 => &$dataN1) {
            $nivel1_text = strtoupper($n1);
            $ind_cp_val  = (strpos($nivel1_text, 'ACTIVO') !== false) ? 'C' : 'P';
            $agrupado_pa_rel = $pa_map[$ind_cp_val] ?? [];
            $es_pasivo = (strpos($nivel1_text, 'PASIVO') !== false);
            
            foreach ($dataN1['grupos'] as $n2 => &$dataN2) {
                foreach ($dataN2['subgrupos'] as $n3 => &$dataN3) {
                    foreach ($dataN3['empresas'] as $emp => &$datos) {
                        $empKey = mb_strtoupper(trim($emp), 'UTF-8');

                        if ($div_saldos_map !== null) {
                            $monto_div = (float) ($div_saldos_map[$emp] ?? $div_saldos_map[$empKey] ?? 0);
                        } else {
                            $monto_div = (float) ($agrupado_pa_rel[$emp] ?? 0);
                        }

                        $monto_485 = 0.0;
                        if ($es_pasivo && $pagar_485_map !== null) {
                            $monto_485 = (float) ($pagar_485_map[$empKey] ?? $pagar_485_map[$emp] ?? 0);
                        }

                        $saldo_total = (float) ($monto_div + $monto_485);

                        $datos['div_saldos'] = $monto_div;
                        $datos['pagar_485'] = $monto_485;
                        $datos['saldo_total'] = $saldo_total;
                        // Para compatibilidad previa con código que use monto_pa:
                        $datos['monto_pa'] = $saldo_total;
                        $datos['diferencia'] = (float) ($datos['monto_view'] - $saldo_total);
                    }
                }
            }
        }
        
        return collect($agrupado);
    }

    private function buildAgrupadoMensual($rows_sf, $pa_por_periodo, $listaperiodos, $div_saldos_por_periodo = null, $pagar_485_por_periodo = null)
    {
        $agrupado = [];
        $curN1 = '';
        $curN2 = '';
        $curN3 = '';

        foreach ($rows_sf as $item) {
            $cab = trim($item['IND_CAB'] ?? '');
            $tit = trim($item['TITULO'] ?? '');
            
            if ($cab === 'B') {
                $curN1 = $tit;
                $curN2 = '';
                $curN3 = '';
            } elseif ($cab === 'C') {
                $curN2 = $tit;
                $curN3 = '';
            } elseif ($cab === 'D') {
                $curN3 = $tit;
            } elseif ($cab === 'E') {
                $emp = $tit;

                if (empty($curN1) || empty($curN2) || empty($curN3)) {
                    continue;
                }

                if (!isset($agrupado[$curN1])) {
                    $agrupado[$curN1] = ['grupos' => []];
                }
                if (!isset($agrupado[$curN1]['grupos'][$curN2])) {
                    $agrupado[$curN1]['grupos'][$curN2] = ['subgrupos' => []];
                }
                if (!isset($agrupado[$curN1]['grupos'][$curN2]['subgrupos'][$curN3])) {
                    $agrupado[$curN1]['grupos'][$curN2]['subgrupos'][$curN3] = ['empresas' => []];
                }
                if (!isset($agrupado[$curN1]['grupos'][$curN2]['subgrupos'][$curN3]['empresas'][$emp])) {
                    $agrupado[$curN1]['grupos'][$curN2]['subgrupos'][$curN3]['empresas'][$emp] = [
                        'txt_cuenta_contable' => '',
                        'periodos' => []
                    ];
                }

                $nivel1_text = strtoupper($curN1);
                $ind_cp_val  = (strpos($nivel1_text, 'ACTIVO') !== false) ? 'C' : 'P';
                $es_pasivo   = (strpos($nivel1_text, 'PASIVO') !== false);
                $empKey      = mb_strtoupper(trim($emp), 'UTF-8');

                foreach ($listaperiodos as $p_mes) {
                    $cp = $p_mes->COD_PERIODO;
                    $monto_view = $this->toFloat($item[$cp] ?? 0);
                    if ($div_saldos_por_periodo !== null) {
                        $monto_div = (float)($div_saldos_por_periodo[$cp][$emp] ?? $div_saldos_por_periodo[$cp][$empKey] ?? 0);
                    } else {
                        $monto_div = (float)($pa_por_periodo[$cp][$ind_cp_val][$emp] ?? 0);
                    }

                    $monto_485 = 0.0;
                    if ($es_pasivo && $pagar_485_por_periodo !== null) {
                        $monto_485 = (float)($pagar_485_por_periodo[$cp][$empKey] ?? $pagar_485_por_periodo[$cp][$emp] ?? 0);
                    }

                    $saldo_total = (float)($monto_div + $monto_485);

                    $agrupado[$curN1]['grupos'][$curN2]['subgrupos'][$curN3]['empresas'][$emp]['periodos'][$cp] = [
                        'monto_view'  => $monto_view,
                        'div_saldos'  => $monto_div,
                        'pagar_485'   => $monto_485,
                        'saldo_total' => $saldo_total,
                        'monto_pa'    => $saldo_total,
                        'diferencia'  => (float)($monto_view - $saldo_total)
                    ];
                }
            }
        }

        return $agrupado;
    }

    public function actionDescargarSituacionFinancieraCuentaSaldoExcel(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '2048M');
        $anio = $request['anio'];
        $periodo_inicio_id = $request['periodo_inicio_id'];
        $periodo_fin_id = $request['periodo_fin_id'];
        $idopcion = $request['idopcion'];
        $tipo_excel = $request['tipo_excel'] ?? 'rapido';
        $cod_empr = Session::get('empresas_meta')->COD_EMPR;

        $p_ini = DB::table('CON.Periodo')->where('COD_PERIODO', $periodo_inicio_id)->first();
        $p_fin = DB::table('CON.Periodo')->where('COD_PERIODO', $periodo_fin_id)->first();

        $listaperiodos = DB::table('CON.Periodo')
            ->where('COD_ANIO', '=', $anio)
            ->where('COD_EMPR', '=', $cod_empr)
            ->where('CON.PERIODO.COD_MES', '>=', $p_ini->COD_MES)
            ->where('CON.PERIODO.COD_MES', '<=', $p_fin->COD_MES)
            ->orderBy('COD_PERIODO', 'ASC')
            ->get();
            
        $periodo_array = $listaperiodos->pluck('COD_PERIODO')->toArray();
        $periodos_str = "";
        $contador = 0;
        foreach ($periodo_array as $periodo) {
            if ($contador == 0) {
                $periodos_str = $periodos_str . "'" . $periodo . "'";
            } else {
                $periodos_str = $periodos_str . ",'" . $periodo . "'";
            }
            $contador++;
        }

        Carbon::setLocale('es');
        setlocale(LC_TIME, 'es_ES.UTF-8');
        $t_ini = Carbon::parse($p_ini->FEC_INICIO)->formatLocalized('%d de %B del %Y');
        $t_fin = Carbon::parse($p_fin->FEC_FIN)->formatLocalized('%d de %B del %Y');
        $subtitulo = "Del " . $t_ini . " Al " . $t_fin;
        $nombre_empresa = Session::get('empresas_meta')->NOM_EMPR;
        
        $letras = array("A", "B", "C", "D", "E", "F", "G", "H", "I", "J", "K", "L", "M", "N", "O", "P", "Q", "R", "S", "T", "U", "V", "W", "X", "Y", "Z", "AA", "AB", "AC", "AD", "AE", "AF", "AG", "AH", "AI", "AJ", "AK", "AL", "AM", "AN", "AO", "AP", "AQ", "AR", "AS", "AT", "AU", "AV", "AW", "AX", "AY", "AZ", "BA", "BB", "BC", "BD", "BE", "BF", "BG", "BH", "BI", "BJ", "BK", "BL", "BM", "BN", "BO", "BP", "BQ", "BR");

        // Lógica de exportación con WEB.GENERAR_ESTADO_FINANCIERO_AUXILIAR
        $periodos_quoted = "'" . implode("','", $periodo_array) . "'";
        $rows_sf = $this->generar_estado_situacion_financiera($cod_empr, $periodos_quoted, 'D');

        $div_saldos_por_periodo = [];
        $pagar_485_por_periodo = [];
        $f_ini_ymd = date('Y-m-d', strtotime($p_ini->FEC_INICIO));
        foreach ($listaperiodos as $p_mes) {
            $f_fin_mes = date('Y-m-d', strtotime($p_mes->FEC_FIN));
            $div_saldos_por_periodo[$p_mes->COD_PERIODO] = $this->getDivSaldosMap($cod_empr, $f_ini_ymd, $f_fin_mes);
            $pagar_485_por_periodo[$p_mes->COD_PERIODO] = $this->getPagarSaldo485Map($cod_empr, $f_fin_mes);
        }

        $agrupado = $this->buildAgrupadoMensual($rows_sf, [], $listaperiodos, $div_saldos_por_periodo, $pagar_485_por_periodo);

            $nombre_archivo = 'SF_MENSUAL_PA_' . date('Ymd_His');
            ob_end_clean(); ob_start();
            return Excel::create($nombre_archivo, function ($excel) use ($nombre_empresa, $subtitulo, $agrupado, $listaperiodos, $letras) {
                $excel->sheet('Comparativo PA', function ($sheet) use ($nombre_empresa, $subtitulo, $agrupado, $listaperiodos, $letras) {
                    $sheet->loadView('reporte.excel.asituacionfinancieracuentasaldomensual_excel')
                        ->with('titulo', $nombre_empresa)
                        ->with('subtitulo', $subtitulo)
                        ->with('agrupado', $agrupado)
                        ->with('periodos', $listaperiodos);

                    $sheet->setStyle(['font' => ['name' => 'Cambria', 'size' => 10]]);
                    $letramerge = $letras[(count($listaperiodos) * 5)];
                    $sheet->mergeCells('A1:' . $letramerge . '1');
                    $sheet->mergeCells('A2:' . $letramerge . '2');
                    $sheet->mergeCells('A3:' . $letramerge . '3');
                    $sheet->mergeCells('A4:' . $letramerge . '4');
                    $sheet->cell('A1:A4', function ($cell) { $cell->setFont(['bold' => true, 'italic' => true]); $cell->setAlignment('center'); });

                    $sheet->setColumnFormat(['B:'.$letramerge => '#,##0.00']);

                });
            })->export('xlsx');
    }

    public function actionDescargarDetalleComparativoEmpresaExcel(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '512M');
        $anio = $request['anio'];
        $periodo_inicio_id = $request['periodo_inicio_id'];
        $periodo_fin_id = $request['periodo_fin_id'];
        $nom_empresa = $request['nom_empresa'];
        $nivel1 = $request['nivel1'];
        $cod_empr = Session::get('empresas_meta')->COD_EMPR;

        $periodos_obj = DB::table('CON.Periodo')
            ->whereIn('COD_PERIODO', [$periodo_inicio_id, $periodo_fin_id])
            ->get()
            ->keyBy('COD_PERIODO');

        $p_ini = $periodos_obj[$periodo_inicio_id] ?? null;
        $p_fin = $periodos_obj[$periodo_fin_id] ?? null;

        if (!$p_fin || !$p_ini) {
            return "Periodo no encontrado.";
        }

        $f_inicio_ymd = date('Y-m-d', strtotime($p_ini->FEC_INICIO));
        $f_fin_ymd = date('Y-m-d', strtotime($p_fin->FEC_FIN));

        // 1. Obtener datos de DIV Saldos (Gestión)
        $divData = $this->getDivSaldosData($cod_empr, $f_inicio_ymd, $f_fin_ymd, false);
        $nom_empresa_key = mb_strtoupper(trim($nom_empresa), 'UTF-8');
        $detalle_pa = $divData['detalle'][$nom_empresa_key] ?? [];

        if (empty($detalle_pa)) {
            foreach ($divData['detalle'] as $k => $rows) {
                if (strcasecmp(trim($k), trim($nom_empresa)) === 0) {
                    $detalle_pa = $rows;
                    break;
                }
            }
        }

        // 2. Obtener datos de Pagar Saldo 485
        $data485 = $this->getPagarSaldo485Data($cod_empr, $f_fin_ymd, false);
        $detalle_485 = $data485['detalle'][$nom_empresa_key] ?? [];

        if (empty($detalle_485)) {
            foreach ($data485['detalle'] as $k => $rows) {
                if (strcasecmp(trim($k), trim($nom_empresa)) === 0) {
                    $detalle_485 = $rows;
                    break;
                }
            }
        }

        if (empty($detalle_pa) && empty($detalle_485)) {
            return "No se encontraron documentos para " . $nom_empresa;
        }

        $nombre_archivo = 'SALDOS_' . str_slug($nom_empresa) . '_' . date('Ymd_His');

        ob_end_clean();
        ob_start();
        return Excel::create($nombre_archivo, function ($excel) use ($nom_empresa, $detalle_pa, $detalle_485) {
            // Pestaña 1: DIV Saldos
            $excel->sheet('DIV Saldos', function ($sheet) use ($nom_empresa, $detalle_pa) {
                $sheet->loadView('reporte.excel.adetallecomparativoempresa_excel')
                    ->with('nom_empresa', $nom_empresa)
                    ->with('detalle_pa', $detalle_pa);
            });

            // Pestaña 2: Pagar Saldo 485
            $excel->sheet('Pagar Saldo 485', function ($sheet) use ($nom_empresa, $detalle_485) {
                $sheet->loadView('reporte.excel.adetalle485_excel')
                    ->with('nom_empresa', $nom_empresa)
                    ->with('detalle_485', $detalle_485);
            });
        })->export('xlsx');
    }

    public function actionAjaxBuscarSituacionFinancieraCuentaSaldo(Request $request)
    {
        $anio              = $request['anio'];
        $periodo_inicio_id = $request['periodo_inicio_id'];
        $periodo_fin_id    = $request['periodo_fin_id'];
        $idopcion          = $request['idopcion'];
        $cod_empr          = Session::get('empresas_meta')->COD_EMPR;

        $__t0 = microtime(true);
        \Log::info('[CSC] === INICIO BUSQUEDA ===', ['empr'=>$cod_empr, 'anio'=>$anio, 'p_ini'=>$periodo_inicio_id, 'p_fin'=>$periodo_fin_id]);

        // OPTIMIZACIÓN: Una sola query para obtener ambos periodos (inicio y fin)
        $periodos_obj = DB::table('CON.Periodo')
            ->whereIn('COD_PERIODO', [$periodo_inicio_id, $periodo_fin_id])
            ->get()
            ->keyBy('COD_PERIODO');

        $p_ini = $periodos_obj[$periodo_inicio_id];
        $p_fin = $periodos_obj[$periodo_fin_id];

        $f_inicio      = date('Ymd', strtotime($p_ini->FEC_INICIO));
        $f_fin         = date('Ymd', strtotime($p_fin->FEC_FIN));
        $f_habilitacion = date('Y-m-d', strtotime($p_fin->FEC_FIN));
        \Log::info('[CSC] PASO 1 - Periodos obtenidos', ['t'=>round(microtime(true)-$__t0,2).'s']);

        // 1. Obtener lista de periodos en el rango
        $lista_periodos = DB::table('CON.Periodo')
            ->where('COD_EMPR', $cod_empr)
            ->where('FEC_INICIO', '>=', $f_inicio)
            ->where('FEC_FIN', '<=', $f_fin)
            ->pluck('COD_PERIODO')
            ->toArray();
        \Log::info('[CSC] PASO 2 - Lista periodos', ['count'=>count($lista_periodos), 't'=>round(microtime(true)-$__t0,2).'s']);

        // 2. Consulta contable via SP WEB.GENERAR_ESTADO_FINANCIERO_AUXILIAR
        $__t2 = microtime(true);
        $periodos_quoted = "'" . implode("','", $lista_periodos) . "'";
        $rows_sf = $this->generar_estado_situacion_financiera($cod_empr, $periodos_quoted, 'D');
        \Log::info('[CSC] PASO 3 - SP GENERAR_ESTADO_FINANCIERO_AUXILIAR', ['rows'=>count($rows_sf), 't_paso'=>round(microtime(true)-$__t2,2).'s', 't_total'=>round(microtime(true)-$__t0,2).'s']);

        // 3. Obtener datos Gestión desde DIV Saldos (DESDE CACHE)
        $__t3 = microtime(true);
        $cacheKeyFilters  = 'sf_cuenta_saldo_filtros_'  . $cod_empr . '_' . Session::getId();
        $cachedFilters    = Cache::get($cacheKeyFilters);
        $force = !$cachedFilters 
            || $cachedFilters['periodo_inicio_id'] !== $periodo_inicio_id
            || $cachedFilters['periodo_fin_id'] !== $periodo_fin_id;

        $f_ini_ymd = date('Y-m-d', strtotime($p_ini->FEC_INICIO));
        $f_fin_ymd = date('Y-m-d', strtotime($p_fin->FEC_FIN));

        \Log::info('[CSC] PASO 4 - Obteniendo DIV Saldos y Pagar 485 (force='.(int)$force.')', ['f_ini'=>$f_ini_ymd, 'f_fin'=>$f_fin_ymd, 't'=>round(microtime(true)-$__t0,2).'s']);
        $div_saldos_map = $this->getDivSaldosMap($cod_empr, $f_ini_ymd, $f_fin_ymd, $force);
        $pagar_485_map  = $this->getPagarSaldo485Map($cod_empr, $f_fin_ymd, $force);
        \Log::info('[CSC] PASO 5 - DIV Saldos y Pagar 485 completado', ['titulares_div'=>count($div_saldos_map), 'titulares_485'=>count($pagar_485_map), 't_paso'=>round(microtime(true)-$__t3,2).'s', 't_total'=>round(microtime(true)-$__t0,2).'s']);

        // 4. Agrupación
        $__t4 = microtime(true);
        $agrupado = $this->buildAgrupado($rows_sf, [], $periodo_fin_id, $div_saldos_map, $pagar_485_map);
        \Log::info('[CSC] PASO 6 - buildAgrupado', ['t_paso'=>round(microtime(true)-$__t4,2).'s', 't_total'=>round(microtime(true)-$__t0,2).'s']);

        // 5. Caché y respuesta
        $cacheKey = 'sf_cuenta_saldo_agrupado_' . $cod_empr . '_' . Session::getId();
        Cache::put($cacheKey, $agrupado, 120);
        Cache::put($cacheKeyFilters, [
            'anio'              => $anio,
            'periodo_inicio_id' => $periodo_inicio_id,
            'periodo_fin_id'    => $periodo_fin_id,
        ], 120);

        $__t5 = microtime(true);
        $view = View::make('reporte.ajax.asituacionfinancieracuentasaldo', [
            'agrupado' => $agrupado,
            'idopcion' => $idopcion,
        ]);
        \Log::info('[CSC] PASO 7 - View::make (render blade)', ['t_paso'=>round(microtime(true)-$__t5,2).'s', 't_total'=>round(microtime(true)-$__t0,2).'s']);
        \Log::info('[CSC] === FIN === TOTAL: '.round(microtime(true)-$__t0,2).'s');
        return $view;
    }

    public function actionSituacionFinancieraCuentaSaldo($idopcion)
    {
        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Ver');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/
        
        View::share('titulo', 'Cuenta Saldo');
        $sel_periodo = '';

        $anio = '';
        $array_anio_pc = $this->pc_array_anio_cuentas_contable(Session::get('empresas_meta')->COD_EMPR);
        $combo_anio_pc = $this->gn_generacion_combo_array('Seleccione año', '', $array_anio_pc);

        $combo_periodo = array('' => 'Seleccione periodo');
        $funcion = $this;
        $lista_datos = array();

        return View::make('reporte.situacionfinancieracuentasaldo',
            [
                'combo_anio_pc' => $combo_anio_pc,
                'combo_periodo' => $combo_periodo,
                'anio' => $anio,
                'sel_periodo' => $sel_periodo,
                'idopcion' => $idopcion,
                'funcion' => $funcion,
                'lista_datos' => $lista_datos,
            ]);
    }

    public function actionAjaxPreloadReporteAdmin(Request $request)
    {
        $cod_empr          = Session::get('empresas_meta')->COD_EMPR;
        $periodo_inicio_id = $request['periodo_inicio_id'] ?? '';
        $periodo_fin_id    = $request['periodo_fin_id'] ?? '';

        if (empty($periodo_fin_id)) {
            return response()->json(['status' => 'error', 'message' => 'Periodo fin requerido']);
        }

        $periodos_ids = array_filter([$periodo_inicio_id, $periodo_fin_id]);
        $periodos_obj = DB::table('CON.Periodo')->whereIn('COD_PERIODO', $periodos_ids)->get()->keyBy('COD_PERIODO');

        $p_fin = $periodos_obj[$periodo_fin_id] ?? null;
        $p_ini = !empty($periodo_inicio_id) ? ($periodos_obj[$periodo_inicio_id] ?? $p_fin) : $p_fin;

        if (!$p_fin) {
            return response()->json(['status' => 'error', 'message' => 'Periodo no encontrado']);
        }

        $f_ini_ymd = date('Y-m-d', strtotime($p_ini->FEC_INICIO));
        $f_fin_ymd = date('Y-m-d', strtotime($p_fin->FEC_FIN));

        $cacheKeyFilters  = 'sf_cuenta_saldo_filtros_'  . $cod_empr . '_' . Session::getId();
        $cachedFilters    = Cache::get($cacheKeyFilters);

        $force = !$cachedFilters 
            || ($cachedFilters['periodo_inicio_id'] ?? '') !== $periodo_inicio_id
            || ($cachedFilters['periodo_fin_id'] ?? '') !== $periodo_fin_id;

        if ($force) {
            \Log::info('[CSC] PRELOAD START - Background caching for DIV Saldos y Pagar 485', ['empr' => $cod_empr, 'f_ini' => $f_ini_ymd, 'f_fin' => $f_fin_ymd]);
            $this->getDivSaldosMap($cod_empr, $f_ini_ymd, $f_fin_ymd, true);
            $this->getPagarSaldo485Map($cod_empr, $f_fin_ymd, true);
            \Log::info('[CSC] PRELOAD END - DIV Saldos y Pagar 485 cached');
        } else {
            \Log::info('[CSC] PRELOAD SKIP - DIV Saldos y Pagar 485 already cached', ['empr' => $cod_empr, 'f_fin' => $f_fin_ymd]);
        }

        return response()->json(['status' => 'success']);
    }
}
