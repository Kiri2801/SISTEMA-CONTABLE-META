<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Traits\GeneralesTraits;
use App\Traits\CuentaSaldosTraits;
use App\Traits\PlanContableTraits;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Session;
use View;

class SituacionFinancieraCuentaSaldoController extends Controller
{
    use GeneralesTraits;
    use CuentaSaldosTraits;
    use PlanContableTraits;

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

    private function buildAgrupado($datos_view, $pa_colec)
    {
        $pa_map = $this->buildPaMap($pa_colec);
        $agrupado = [];

        // 1. Single pass aggregation using native arrays (100x faster than Laravel Collections)
        foreach ($datos_view as $item) {
            $n1 = $item->nivel1;
            $n2 = $item->nivel2;
            $n3 = $item->nivel3;
            $emp = $item->nom_empresa;
            
            $monto = $this->toFloat($item->CAN_DEBE_MN) - $this->toFloat($item->CAN_HABER_MN);
            
            if (!isset($agrupado[$n1])) {
                $agrupado[$n1] = ['total' => 0.0, 'grupos' => []];
            }
            $agrupado[$n1]['total'] += $monto;
            
            if (!isset($agrupado[$n1]['grupos'][$n2])) {
                $agrupado[$n1]['grupos'][$n2] = ['total' => 0.0, 'subgrupos' => []];
            }
            $agrupado[$n1]['grupos'][$n2]['total'] += $monto;
            
            if (!isset($agrupado[$n1]['grupos'][$n2]['subgrupos'][$n3])) {
                $agrupado[$n1]['grupos'][$n2]['subgrupos'][$n3] = ['total' => 0.0, 'empresas' => []];
            }
            $agrupado[$n1]['grupos'][$n2]['subgrupos'][$n3]['total'] += $monto;
            
            if (!isset($agrupado[$n1]['grupos'][$n2]['subgrupos'][$n3]['empresas'][$emp])) {
                $agrupado[$n1]['grupos'][$n2]['subgrupos'][$n3]['empresas'][$emp] = [
                    'monto_view' => 0.0,
                    'monto_pa' => 0.0,
                    'diferencia' => 0.0,
                    'txt_cuenta_contable' => $item->TXT_CUENTA_CONTABLE ?? ''
                ];
            }
            $agrupado[$n1]['grupos'][$n2]['subgrupos'][$n3]['empresas'][$emp]['monto_view'] += $monto;
        }

        // 2. Post-process to calculate PA and differences
        foreach ($agrupado as $n1 => &$dataN1) {
            $nivel1_text = strtoupper($n1);
            $ind_cp_val  = (strpos($nivel1_text, 'ACTIVO') !== false) ? 'C' : 'P';
            $agrupado_pa_rel = $pa_map[$ind_cp_val] ?? [];
            
            foreach ($dataN1['grupos'] as $n2 => &$dataN2) {
                foreach ($dataN2['subgrupos'] as $n3 => &$dataN3) {
                    foreach ($dataN3['empresas'] as $emp => &$datos) {
                        $monto_pa = (float) ($agrupado_pa_rel[$emp] ?? 0);
                        $datos['monto_pa'] = $monto_pa;
                        $datos['diferencia'] = (float) ($datos['monto_view'] - $monto_pa);
                    }
                }
            }
        }
        
        return collect($agrupado);
    }

    private function buildAgrupadoMensual($agrupado, $datos_view, $pa_colec, $cod_periodo)
    {
        $pa_map = $this->buildPaMap($pa_colec);

        foreach ($datos_view as $item) {
            $n1 = $item->nivel1;
            $n2 = $item->nivel2;
            $n3 = $item->nivel3;
            $emp = $item->nom_empresa;
            
            $monto = $this->toFloat($item->CAN_DEBE_MN) - $this->toFloat($item->CAN_HABER_MN);
            
            if (!isset($agrupado[$n1])) {
                $agrupado[$n1] = ['grupos' => []];
            }
            if (!isset($agrupado[$n1]['grupos'][$n2])) {
                $agrupado[$n1]['grupos'][$n2] = ['subgrupos' => []];
            }
            if (!isset($agrupado[$n1]['grupos'][$n2]['subgrupos'][$n3])) {
                $agrupado[$n1]['grupos'][$n2]['subgrupos'][$n3] = ['empresas' => []];
            }
            if (!isset($agrupado[$n1]['grupos'][$n2]['subgrupos'][$n3]['empresas'][$emp])) {
                $agrupado[$n1]['grupos'][$n2]['subgrupos'][$n3]['empresas'][$emp] = [
                    'txt_cuenta_contable' => $item->TXT_CUENTA_CONTABLE ?? '',
                    'periodos' => []
                ];
            }
            if (!isset($agrupado[$n1]['grupos'][$n2]['subgrupos'][$n3]['empresas'][$emp]['periodos'][$cod_periodo])) {
                $agrupado[$n1]['grupos'][$n2]['subgrupos'][$n3]['empresas'][$emp]['periodos'][$cod_periodo] = [
                    'monto_view' => 0.0,
                    'monto_pa' => 0.0,
                    'diferencia' => 0.0
                ];
            }
            $agrupado[$n1]['grupos'][$n2]['subgrupos'][$n3]['empresas'][$emp]['periodos'][$cod_periodo]['monto_view'] += $monto;
        }

        // 2. Post-process to calculate PA and differences for this period
        foreach ($agrupado as $n1 => &$dataN1) {
            $nivel1_text = strtoupper($n1);
            $ind_cp_val  = (strpos($nivel1_text, 'ACTIVO') !== false) ? 'C' : 'P';
            $agrupado_pa_rel = $pa_map[$ind_cp_val] ?? [];
            
            foreach ($dataN1['grupos'] as $n2 => &$dataN2) {
                foreach ($dataN2['subgrupos'] as $n3 => &$dataN3) {
                    foreach ($dataN3['empresas'] as $emp => &$datos) {
                        // Only add PA if this period was processed in the loop
                        if (!isset($datos['periodos'][$cod_periodo])) {
                            $datos['periodos'][$cod_periodo] = [
                                'monto_view' => 0.0,
                                'monto_pa' => 0.0,
                                'diferencia' => 0.0
                            ];
                        }
                        $monto_pa = (float) ($agrupado_pa_rel[$emp] ?? 0);
                        $datos['periodos'][$cod_periodo]['monto_pa'] = $monto_pa;
                        $datos['periodos'][$cod_periodo]['diferencia'] = (float) ($datos['periodos'][$cod_periodo]['monto_view'] - $monto_pa);
                    }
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
        
        $letras = array("A", "B", "C", "D", "E", "F", "G", "H", "I", "J", "K", "L", "M", "N", "O", "P", "Q", "R", "S", "T", "U", "V", "W", "X", "Y", "Z", "AA", "AB", "AC", "AD", "AE", "AF", "AG", "AH", "AI", "AJ", "AK", "AL", "AM", "AN");

        // Lógica de exportación
        $agrupado = [];
        
        // Para "Cuenta Saldo", los saldos son acumulativos, por lo que cada mes debe incluir los movimientos 
        // desde enero hasta ese mes.
            foreach ($listaperiodos as $p_mes) {
                // Obtener todos los periodos desde el inicio del año hasta este mes
                $periodos_hasta_mes = DB::table('CON.Periodo')
                    ->where('COD_ANIO', '=', $anio)
                    ->where('COD_EMPR', '=', $cod_empr)
                    ->where('CON.PERIODO.COD_MES', '<=', $p_mes->COD_MES)
                    ->pluck('COD_PERIODO')->toArray();
                    
                $p_str = implode(',', $periodos_hasta_mes); // Sin comillas simples para OBTENER_DATOS_SF
                
                $datos_view = collect(DB::select("SET NOCOUNT ON; EXEC WEB.OBTENER_DATOS_SF @COD_EMPR=?, @PERIODOS=?, @ANIO=?, @EMPRESA_ID=?", [$cod_empr, $p_str, $anio, $cod_empr]));
                
                $f_habilitacion = date('Y-m-d', strtotime($p_mes->FEC_FIN));
                $pa_raw = $this->getCachedReporteAdmin($cod_empr, $f_habilitacion);
                
                $agrupado = $this->buildAgrupadoMensual($agrupado, $datos_view, collect($pa_raw), $p_mes->COD_PERIODO);
            }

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
                    $letramerge = $letras[(count($listaperiodos) * 3)];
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

        $p_fin = DB::table('CON.Periodo')->where('COD_PERIODO', $periodo_fin_id)->first();
        $p_ini = DB::table('CON.Periodo')->where('COD_PERIODO', $periodo_inicio_id)->first();
        $f_habilitacion = date('Y-m-d', strtotime($p_fin->FEC_FIN));

        $lista_periodos_pluck = DB::table('CON.Periodo')
            ->where('COD_EMPR', $cod_empr)
            ->where('FEC_INICIO', '>=', date('Ymd', strtotime($p_ini->FEC_INICIO)))
            ->where('FEC_FIN', '<=', date('Ymd', strtotime($p_fin->FEC_FIN)))
            ->pluck('COD_PERIODO')->toArray();

        // 1. Datos Contables detallados
        $detalle_view = DB::table('WEB_DATOS_SF')
            ->where('COD_EMPR', $cod_empr)
            ->whereIn('COD_PERIODO', $lista_periodos_pluck)
            ->where('nom_empresa', $nom_empresa)
            ->where('nivel1', $nivel1)
            ->where('anio_cuenta', $anio)
            ->where('empresa_id_cuenta', $cod_empr)
            ->where('anio', $anio)
            ->where('empresa_id', $cod_empr)
            ->get();

        if($detalle_view->isEmpty()) return "No hay datos contables para esta empresa.";

        // Determinar IND_CP basado en nivel1 del primer registro
        $nivel1_v = strtoupper($detalle_view->first()->nivel1);
        $ind_cp_v = (strpos($nivel1_v, 'ACTIVO') !== false) ? 'C' : 'P';

        // 2. Obtener datos Gestión (DESDE CACHE) filtrando por nombre y Naturaleza (IND_CP)
        $datos_pa_all = $this->getCachedReporteAdmin($cod_empr, $f_habilitacion);
        $detalle_pa = collect($datos_pa_all)
            ->where('NOM_CLIENTE', $nom_empresa)
            ->where('IND_CP', $ind_cp_v)
            ->map(function($item) {
                $monto = $this->toFloat($item->CAN_SALDO);
                if($item->COD_MONEDA == 'MON0000000000002') {
                    $monto = $monto * $this->toFloat($item->Tcambio);
                }
                $item->CAN_SALDO = $monto;
                return $item;
            });

        // Cruce Maestro con Normalización de Llave
        $cruce = [];
        $view_map = [];
        foreach($detalle_view as $v) {
            // Normalizar llave contable: F083-00003248 (siempre 8 a la derecha)
            $serie = trim($v->nro_serie);
            $doc_full = str_pad(trim($v->nro_doc), 8, '0', STR_PAD_LEFT);
            $doc_8 = substr($doc_full, -8); // Asegurar solo 8 caracteres
            $key = $serie . '-' . $doc_8;
            $view_map[$key][] = $v;
        }

        $pa_map = [];
        foreach($detalle_pa as $p) {
            // Normalizar llave gestión: NroDocumento split and force 8 correlativo
            $key_raw = trim($p->NroDocumento);
            $parts = explode('-', $key_raw);
            if(count($parts) == 2) {
                $serie = trim($parts[0]);
                $doc_full = str_pad(trim($parts[1]), 8, '0', STR_PAD_LEFT);
                $doc_8 = substr($doc_full, -8); // Forzar solo 8 caracteres (ej: 0000011065 -> 00011065)
                $key_norm = $serie . '-' . $doc_8;
            } else {
                $key_norm = $key_raw;
            }
            $pa_map[$key_norm][] = $p;
        }

        $todas_las_llaves = array_unique(array_merge(array_keys($view_map), array_keys($pa_map)));

        foreach($todas_las_llaves as $key) {
            $views = isset($view_map[$key]) ? $view_map[$key] : [null];
            $pas = isset($pa_map[$key]) ? $pa_map[$key] : [null];
            
            $max = max(count($views), count($pas));
            for($i=0; $i<$max; $i++) {
                $cruce[] = [
                    'key' => $key,
                    'view' => isset($views[$i]) ? $views[$i] : null,
                    'pa' => isset($pas[$i]) ? $pas[$i] : null
                ];
            }
        }

        $nombre_archivo = 'DETALLE_COMPARATIVO_' . str_slug($nom_empresa) . '_' . date('Ymd');

        ob_end_clean();
        ob_start();
        return Excel::create($nombre_archivo, function ($excel) use ($nom_empresa, $cruce) {
            $excel->sheet('Detalle', function ($sheet) use ($nom_empresa, $cruce) {
                $sheet->loadView('reporte.excel.adetallecomparativoempresa_excel')
                    ->with('nom_empresa', $nom_empresa)
                    ->with('cruce', $cruce);
            });
        })->export('xls');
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

        // 2. Consulta contable via SP optimizado
        $__t2 = microtime(true);
        $periodos_str = implode(',', $lista_periodos);
        $datos_view = collect(DB::select("SET NOCOUNT ON; EXEC WEB.OBTENER_DATOS_SF
            @COD_EMPR=?, @PERIODOS=?, @ANIO=?, @EMPRESA_ID=?",
            [$cod_empr, $periodos_str, $anio, $cod_empr]));
        \Log::info('[CSC] PASO 3 - SP OBTENER_DATOS_SF', ['rows'=>count($datos_view), 't_paso'=>round(microtime(true)-$__t2,2).'s', 't_total'=>round(microtime(true)-$__t0,2).'s']);

        // 3. Obtener datos Gestión (DESDE CACHE)
        $__t3 = microtime(true);
        $cacheKeyFilters  = 'sf_cuenta_saldo_filtros_'  . $cod_empr . '_' . Session::getId();
        $cachedFilters    = Cache::get($cacheKeyFilters);
        $force = !$cachedFilters || $cachedFilters['periodo_fin_id'] !== $periodo_fin_id;
        \Log::info('[CSC] PASO 4 - Llamando SP Admin (force='.(int)$force.')', ['t'=>round(microtime(true)-$__t0,2).'s']);
        $datos_pa_raw = $this->getCachedReporteAdmin($cod_empr, $f_habilitacion, $force);
        $pa_colec = collect($datos_pa_raw);
        \Log::info('[CSC] PASO 5 - SP Admin completado', ['rows'=>count($pa_colec), 't_paso'=>round(microtime(true)-$__t3,2).'s', 't_total'=>round(microtime(true)-$__t0,2).'s']);

        // 4. Agrupación
        $__t4 = microtime(true);
        $agrupado = $this->buildAgrupado($datos_view, $pa_colec);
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
        $cod_empr       = Session::get('empresas_meta')->COD_EMPR;
        $periodo_fin_id = $request['periodo_fin_id'];

        $p_fin = DB::table('CON.Periodo')->where('COD_PERIODO', $periodo_fin_id)->first();
        if (!$p_fin) {
            return response()->json(['status' => 'error', 'message' => 'Periodo no encontrado']);
        }

        $f_habilitacion = date('Y-m-d', strtotime($p_fin->FEC_FIN));

        $cacheKeyFilters  = 'sf_cuenta_saldo_filtros_'  . $cod_empr . '_' . Session::getId();
        $cachedFilters    = Cache::get($cacheKeyFilters);

        $force = !$cachedFilters || $cachedFilters['periodo_fin_id'] !== $periodo_fin_id;

        // Si es necesario, ejecutamos el SP en segundo plano. Esto demorará, 
        // pero como es asíncrono desde el frontend, no bloquea la UI.
        if ($force) {
            \Log::info('[CSC] PRELOAD START - Background caching for SP Admin', ['empr' => $cod_empr, 'p_fin' => $periodo_fin_id]);
            $this->getCachedReporteAdmin($cod_empr, $f_habilitacion, true);
            \Log::info('[CSC] PRELOAD END - SP Admin cached');
        } else {
            \Log::info('[CSC] PRELOAD SKIP - SP Admin already cached', ['empr' => $cod_empr, 'p_fin' => $periodo_fin_id]);
        }

        return response()->json(['status' => 'success']);
    }
}
